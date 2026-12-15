<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Anime;
use App\Services\Recommendation\HybridRecommender;
use App\Services\Research\OfflineResearchEvaluator;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\ResearchContentVectors;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Evaluasi agregat berbasis split v8B, tidak mengubah DB rekomendasi / model. */
final class ResearchEvaluateV8C extends Command
{
    protected $signature = 'anime:research-evaluate-v8c
        {--seed=2026 : Seed split yang sama dengan v8B}
        {--test-ratio=0.20 : Target rasio TEST per User}
        {--min-ratings=5 : Minimal rating User agar ikut holdout}
        {--min-train=3 : Minimal rating TRAIN tiap User}
        {--min-item-train=1 : Minimal TRAIN per anime}
        {--k=10 : Top-K untuk metrik ranking (1-100)}
        {--threshold=8 : Rating relevan minimum (1-10)}
        {--save : Simpan laporan agregat secara privat agar dashboard Admin bisa membacanya}';

    protected $description = 'Evaluasi riset offline UBCF, CBF, Hybrid dan popularitas dengan split rating v8B (default read-only)';

    public function handle(HybridRecommender $engine): int
    {
        $seed = (string) $this->option('seed');
        $ratioText = (string) $this->option('test-ratio');
        $ratio = (float) $ratioText;
        $minRatings = filter_var($this->option('min-ratings'), FILTER_VALIDATE_INT);
        $minTrain = filter_var($this->option('min-train'), FILTER_VALIDATE_INT);
        $minItemTrain = filter_var($this->option('min-item-train'), FILTER_VALIDATE_INT);
        $k = filter_var($this->option('k'), FILTER_VALIDATE_INT);
        $threshold = filter_var($this->option('threshold'), FILTER_VALIDATE_INT);
        $save = (bool) $this->option('save');

        if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $seed)
            || !preg_match('/^0?\.\d{1,6}$/D', $ratioText) || $ratio < 0.05 || $ratio > 0.50
            || $minRatings === false || $minTrain === false || $minItemTrain === false
            || $minRatings < 2 || $minRatings > 5000 || $minTrain < 1 || $minTrain >= $minRatings
            || $minItemTrain < 1 || $minItemTrain > 5000
            || $k === false || $k < 1 || $k > 100
            || $threshold === false || $threshold < 1 || $threshold > 10) {
            $this->error('Parameter tidak valid. Gunakan opsi sesuai perintah anime:research-split-v8b, k 1–100, threshold 1–10.');
            return self::FAILURE;
        }

        try {
            $catalog = Anime::publicVisible()->with(['genres', 'themes', 'studios'])
                ->orderBy('id')->limit(2001)->get();
            if ($catalog->count() > 2000) {
                throw new \RuntimeException('Lebih dari 2.000 anime. Evaluator v8C memerlukan proses batch/optimasi untuk data lebih besar.');
            }
            if ($catalog->count() < 2) throw new \RuntimeException('Minimal dua anime publik diperlukan untuk evaluasi.');
            $vectors = ResearchContentVectors::fromCatalog($catalog);
            $rows = DB::table('user_ratings as r')
                ->join('users as u', 'u.id', '=', 'r.user_id')
                ->join('anime as a', 'a.id', '=', 'r.anime_id')
                ->where('u.role', 'user')->where('u.is_active', 1)
                ->whereNull('a.deleted_at')->where('a.is_published', 1)
                ->where('a.is_adult', 0)->whereIn('a.audience_rating', ['GENERAL', 'TEEN'])
                ->whereBetween('r.rating', [1, 10])
                ->orderBy('r.user_id')->orderBy('r.anime_id')
                ->limit(200001)->get(['r.user_id', 'r.anime_id', 'r.rating']);
            if ($rows->count() > 200000) throw new \RuntimeException('Lebih dari 200.000 rating. Batasi dataset atau gunakan pipeline batch.');
            $trainTest = $rows->map(static fn (object $r): array => [
                'user_id' => (int) $r->user_id,
                'anime_id' => (int) $r->anime_id,
                'rating' => (int) $r->rating,
            ])->all();
            if (count(array_unique(array_column($trainTest, 'user_id'))) > 250) {
                throw new \RuntimeException('Lebih dari 250 User. Evaluasi Pearson v8C perlu optimasi batch sebelum skala lebih besar.');
            }
            $split = RatingHoldoutSplitter::split($trainTest, $seed, $ratio, $minRatings, $minTrain, $minItemTrain);
            if (!$split['test']) {
                throw new \RuntimeException('Tidak ada rating TEST. Tambah interaksi atau sesuaikan parameter holdout.');
            }
            $config = $engine->config();
            $result = OfflineResearchEvaluator::evaluate(
                $split['train'], $split['test'], $vectors, $config, $k, $threshold
            );
            $result['protocol'] = [
                'label' => 'NOCTURNE v8C — Evaluasi riset terpisah',
                'created_at_utc' => gmdate(DATE_ATOM),
                'split_method' => 'per_user_deterministic_hash_holdout_v8b',
                'seed' => $seed,
                'requested_test_ratio' => $ratio,
                'actual_test_ratio' => round(count($split['test']) / max(1, count($trainTest)), 6),
                'min_ratings' => $minRatings,
                'min_train' => $minTrain,
                'min_item_train' => $minItemTrain,
                'top_k' => $k,
                'relevance_threshold' => $threshold,
                'data_fingerprint_sha256' => hash('sha256', json_encode($trainTest, JSON_THROW_ON_ERROR)),
                'model_configuration' => [
                    'neighbors_k' => $config['neighbors_k'],
                    'min_common_ratings' => $config['min_common_ratings'],
                    'shrinkage_lambda' => $config['shrinkage_lambda'],
                    'base_cf_weight' => $config['base_cf_weight'],
                    'minimum_ratings_for_full_cf' => $config['minimum_ratings_for_full_cf'],
                    'minimum_neighbors_for_full_cf' => $config['minimum_neighbors_for_full_cf'],
                ],
                'privacy_note' => 'Hanya ringkasan metrik. Tidak menyimpan ID/nama/email/rating individu.',
                'comparability_note' => 'Tidak setara dengan anime:evaluate versi lama yang memakai split kronologis.',
            ];
            $result['split'] = $split['stats'];

            $this->info('NOCTURNE v8C — Evaluasi Offline ('.($save ? 'SIMPAN LAPORAN' : 'PRATINJAU READ-ONLY').')');
            $this->table(['Data', 'Jumlah'], [
                ['Rating TRAIN', $result['summary']['train_ratings']],
                ['Rating TEST', $result['summary']['test_ratings']],
                ['User TEST', $result['summary']['test_users']],
                ['User TEST dengan rating relevan', $result['summary']['users_with_relevant_test']],
                ['Anime dalam katalog', $result['summary']['catalog_items']],
                ['Top-K', $k],
                ['Ambang relevansi', $threshold],
            ]);
            $format = static fn (?float $n): string => $n === null ? 'N/A' : number_format($n, 4, '.', '');
            $display = [];
            foreach ($result['method_metrics'] as $method => $metrics) {
                $display[] = [
                    strtoupper($method),
                    $format($metrics['precision_at_k']),
                    $format($metrics['recall_at_k']),
                    $format($metrics['ndcg_at_k']),
                    $format($metrics['coverage_at_k']),
                    $format($metrics['mae']),
                    $format($metrics['rmse']),
                ];
            }
            $this->table(['Metode', 'P@K', 'R@K', 'NDCG@K', 'Coverage@K', 'MAE', 'RMSE'], $display);
            foreach ($result['warnings'] as $warning) $this->warn($warning);
            $this->line('MAE dan RMSE hanya untuk prediksi UBCF berskala rating (jika ada sampel valid).');
            $this->line('Tidak ada data TEST yang dipakai untuk membentuk model; rekomendasi online tidak diubah.');
            if (!$save) {
                $this->info('Pratinjau selesai. Database dan berkas laporan tidak diubah.');
                $this->line('Tambahkan --save untuk mengaktifkan tampilan hasil pada /admin/research.');
                return self::SUCCESS;
            }
            $directory = storage_path('app/research/v8c');
            if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
                throw new \RuntimeException('Gagal membuat folder laporan penelitian.');
            }
            $body = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $filename = gmdate('Ymd_His').'_'.bin2hex(random_bytes(3)).'.json';
            if (file_put_contents($directory.DIRECTORY_SEPARATOR.$filename, $body, LOCK_EX) === false
                || file_put_contents($directory.DIRECTORY_SEPARATOR.'latest.json', $body, LOCK_EX) === false) {
                throw new \RuntimeException('Gagal menyimpan laporan JSON.');
            }
            $this->info('Laporan agregat tersimpan: '.$directory.DIRECTORY_SEPARATOR.$filename);
            $this->info('Buka /admin/research untuk visualisasi. Tidak ada database yang diubah.');
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Evaluasi gagal: '.$exception->getMessage());
            return self::FAILURE;
        }
    }
}
