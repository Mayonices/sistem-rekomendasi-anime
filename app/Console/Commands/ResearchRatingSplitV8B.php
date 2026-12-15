<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Research\RatingHoldoutSplitter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Prepare an external research train/test split WITHOUT changing model data.
 * Default: read-only preview. --export only writes files in private storage/.
 */
final class ResearchRatingSplitV8B extends Command
{
    protected $signature = 'anime:research-split-v8b
        {--seed=2026 : Seed deterministik (1-40 karakter huruf/angka/-/_)}
        {--test-ratio=0.20 : Target rasio data uji per User (0.05-0.50)}
        {--min-ratings=5 : Minimal rating User untuk memperoleh data uji}
        {--min-train=3 : Minimal rating latih per User}
        {--min-item-train=1 : Minimal rating latih per anime}
        {--export : Simpan train.csv, test.csv dan manifest.json ke storage/app/research/v8b}';

    protected $description = 'Pratinjau/pemisahan rating train-test yang deterministik tanpa mengubah database';

    public function handle(): int
    {
        $seed = (string) $this->option('seed');
        $ratioString = (string) $this->option('test-ratio');
        $minRatings = filter_var($this->option('min-ratings'), FILTER_VALIDATE_INT);
        $minTrain = filter_var($this->option('min-train'), FILTER_VALIDATE_INT);
        $minItemTrain = filter_var($this->option('min-item-train'), FILTER_VALIDATE_INT);
        $export = (bool) $this->option('export');

        if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $seed)
            || !preg_match('/^(0?\.\d+|0?\.\d{1,6})$/D', $ratioString)
            || (float) $ratioString < 0.05 || (float) $ratioString > 0.50
            || $minRatings === false || $minTrain === false || $minItemTrain === false
            || $minRatings < 2 || $minRatings > 5000 || $minTrain < 1 || $minTrain >= $minRatings
            || $minItemTrain < 1 || $minItemTrain > 5000) {
            $this->error('Parameter tidak valid. Rasio 0.05–0.50; min-ratings > min-train >=1; min-item-train >=1.');
            return self::FAILURE;
        }

        $query = DB::table('user_ratings as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->join('anime as a', 'a.id', '=', 'r.anime_id')
            ->where('u.role', 'user')->where('u.is_active', 1)
            ->whereNull('a.deleted_at')->where('a.is_published', 1)
            ->where('a.is_adult', 0)->whereIn('a.audience_rating', ['GENERAL', 'TEEN'])
            ->whereBetween('r.rating', [1, 10]);
        // Explicit guard: the preview should not exhaust memory on huge datasets.
        $maxRows = 200000;
        $data = (clone $query)->select(['r.user_id', 'r.anime_id', 'r.rating'])
            ->orderBy('r.user_id')->orderBy('r.anime_id')->limit($maxRows + 1)->get();
        if ($data->count() > $maxRows) {
            $this->error('Lebih dari 200.000 rating. Gunakan pipeline chunk/streaming untuk dataset lebih besar. Tidak ada data diubah.');
            return self::FAILURE;
        }
        if ($data->isEmpty()) {
            $this->warn('Belum ada rating valid pada katalog publik dari User aktif. Tidak ada data diubah.');
            return self::SUCCESS;
        }

        $rows = $data->map(static fn (object $row): array => [
            'user_id' => (int) $row->user_id,
            'anime_id' => (int) $row->anime_id,
            'rating' => (int) $row->rating,
        ])->all();
        try {
            $result = RatingHoldoutSplitter::split(
                $rows, $seed, (float) $ratioString, $minRatings, $minTrain, $minItemTrain
            );
        } catch (Throwable $e) {
            $this->error('Split gagal: ' . $e->getMessage());
            return self::FAILURE;
        }
        $stats = $result['stats'];
        $this->info('NOCTURNE v8B — Split rating offline (' . ($export ? 'EKSPOR FILE' : 'PRATINJAU READ-ONLY') . ')');
        $this->table(['Indikator', 'Nilai'], [
            ['Jumlah rating sumber', $stats['source_ratings']],
            ['Jumlah User sumber', $stats['source_users']],
            ['Jumlah anime yang memiliki rating', $stats['source_items']],
            ['User memenuhi syarat untuk holdout', $stats['eligible_test_users']],
            ['User benar-benar memiliki data uji', $stats['users_with_test']],
            ['User hanya untuk pelatihan', $stats['users_train_only']],
            ['Rating TRAIN', $stats['train_ratings']],
            ['Rating TEST', $stats['test_ratings']],
            ['Target rating TEST', $stats['desired_test_ratings']],
            ['User gagal mencapai target TEST karena proteksi item', $stats['users_below_test_target']],
            ['Rasio TEST aktual', number_format(100 * $stats['test_ratings'] / $stats['source_ratings'], 2, '.', '') . '%'],
        ]);
        $this->line('Pembagian acak deterministik per pengguna; item di TEST tetap mempunyai data TRAIN.');
        $this->warn('PENTING: rating User demo/simulasi bukan hasil eksperimen pada pengguna nyata.');
        $this->warn('Perintah ini BELUM menjalankan perhitungan/evaluasi Hybrid; perintah anime:evaluate yang lama memakai split tersendiri.');
        if (!$export) {
            $this->info('Pratinjau selesai. Tidak ada file ekspor ataupun baris database yang berubah.');
            $this->line('Gunakan --export hanya jika ingin menyiapkan berkas data latihan dan uji di storage/app/research/v8b.');
            return self::SUCCESS;
        }
        if ($stats['test_ratings'] < 1 || $stats['users_with_test'] < 1) {
            $this->error('Tidak ada data TEST yang valid. Ekspor dibatalkan; perbesar dataset atau ubah kriteria holdout.');
            return self::FAILURE;
        }

        $users = array_values(array_unique(array_column($rows, 'user_id')));
        sort($users, SORT_NUMERIC);
        $pseudonyms = [];
        foreach ($users as $idx => $userId) $pseudonyms[(int) $userId] = 'U' . str_pad((string) ($idx + 1), 6, '0', STR_PAD_LEFT);

        $base = storage_path('app/research/v8b');
        $directory = $base . DIRECTORY_SEPARATOR . gmdate('Ymd_His') . '_' . bin2hex(random_bytes(3));
        try {
            if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
                throw new RuntimeException('Tidak bisa membuat folder output.');
            }
            $this->exportCsv($directory . DIRECTORY_SEPARATOR . 'train.csv', $result['train'], $pseudonyms);
            $this->exportCsv($directory . DIRECTORY_SEPARATOR . 'test.csv', $result['test'], $pseudonyms);
            $manifest = [
                'name' => 'NOCTURNE v8B research holdout',
                'created_at_utc' => gmdate(DATE_ATOM),
                'algorithm' => 'per_user_deterministic_hash_holdout',
                'seed' => $seed,
                'test_ratio_requested' => (float) $ratioString,
                'min_ratings_per_test_user' => $minRatings,
                'min_train_per_user' => $minTrain,
                'min_train_per_item' => $minItemTrain,
                'filters' => 'active role=user, public anime, GENERAL/TEEN, rating 1..10',
                'stats' => $stats,
                'files_sha256' => [
                    'train.csv' => hash_file('sha256', $directory . DIRECTORY_SEPARATOR . 'train.csv'),
                    'test.csv' => hash_file('sha256', $directory . DIRECTORY_SEPARATOR . 'test.csv'),
                ],
                'privacy' => 'Pseudonyms are NOT full anonymization. Keep files private; no email/name/raw user IDs exported.',
                'research_warning' => 'Demo/synthetic ratings are only for technical validation, not evidence about real users.',
                'integration_warning' => 'Live recommendation database and existing anime:evaluate were NOT modified. Offline evaluator must train on train.csv only.',
            ];
            $manifestPath = $directory . DIRECTORY_SEPARATOR . 'manifest.json';
            $written = file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            if ($written === false) throw new RuntimeException('Gagal menyimpan manifest.');
        } catch (Throwable $e) {
            foreach (['train.csv', 'test.csv', 'manifest.json'] as $file) {
                $path = $directory . DIRECTORY_SEPARATOR . $file;
                if (is_file($path)) @unlink($path);
            }
            if (is_dir($directory)) @rmdir($directory);
            $this->error('Ekspor gagal: ' . $e->getMessage());
            return self::FAILURE;
        }
        $this->info('Berkas berhasil dibuat di: ' . $directory);
        $this->line('train.csv, test.csv, manifest.json (tanpa nama/email pengguna).');
        $this->warn('Jangan membagikan berkas train/test mentah secara publik. Ini berisi pola rating pengguna.');
        return self::SUCCESS;
    }

    /** @param array<int, array<string,int>> $rows */
    private function exportCsv(string $file, array $rows, array $pseudonyms): void
    {
        $handle = fopen($file, 'wb');
        if ($handle === false) throw new RuntimeException('Tidak dapat membuka file CSV: ' . $file);
        try {
            if (fputcsv($handle, ['user_key', 'anime_id', 'rating'], ',', '"', '') === false) {
                throw new RuntimeException('Tidak dapat menulis header CSV.');
            }
            foreach ($rows as $row) {
                if (fputcsv($handle, [$pseudonyms[$row['user_id']], $row['anime_id'], $row['rating']], ',', '"', '') === false) {
                    throw new RuntimeException('Gagal menulis rating ke CSV.');
                }
            }
        } finally {
            fclose($handle);
        }
    }
}
