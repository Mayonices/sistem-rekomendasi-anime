<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Services\Recommendation\HybridRecommender;
use App\Services\Research\OfflineResearchEvaluator;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\RealCohortV21;
use App\Services\Research\ResearchContentVectors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use InvalidArgumentException;

/** Admin-only evaluation. Reads live eligible ratings, stores aggregate report only. */
final class RealCohortV21Controller extends Controller
{
    private function reportPath(Request $request): string
    {
        return storage_path('app/research/v21-verified-cohort/admin-'.(int)$request->user()->id.'.json');
    }

    private function loadReport(Request $request): ?array
    {
        $path = $this->reportPath($request);
        if (!is_file($path)) return null;
        try {
            $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            abort(422, 'Laporan v21 rusak; periksa backup sebelum menjalankan evaluasi lagi.');
        }
        if (!is_array($data) || ($data['type'] ?? '') !== 'ADMIN_DECLARED_REAL_COHORT_EXPLORATORY') {
            abort(422, 'Laporan v21 tidak valid.');
        }
        return $data;
    }

    private function eligibleUserQuery()
    {
        return DB::table('user_ratings as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->join('anime as a', 'a.id', '=', 'r.anime_id')
            ->where('u.role', 'user')->where('u.is_active', 1)
            ->whereNull('a.deleted_at')->where('a.is_published', 1)
            ->where('a.is_adult', 0)->whereIn('a.audience_rating', ['GENERAL', 'TEEN'])
            ->whereBetween('r.rating', [1, 10]);
    }

    public function index(Request $request)
    {
        $participants = $this->eligibleUserQuery()->select('u.id')
            ->selectRaw('COUNT(*) as rating_count')
            ->groupBy('u.id')->orderBy('u.id')->limit(251)->get();
        $tooMany = $participants->count() > 250;
        $participants = $participants->take(250)->map(static fn ($row): array => [
            'id' => (int) $row->id,
            'rating_count' => (int) $row->rating_count,
            'eligible' => (int) $row->rating_count >= 5,
        ])->all();
        return Inertia::render('admin/real-cohort-v21', [
            'candidates' => $participants,
            'candidate_overflow' => $tooMany,
            'catalog_count' => Anime::publicVisible()->count(),
            'report' => $this->loadReport($request),
            'results_available' => is_file(app_path('Http/Controllers/Admin/ResearchResultsV20Controller.php')),
        ]);
    }

    public function store(Request $request, HybridRecommender $engine)
    {
        $validated = $request->validate([
            'participant_ids' => ['required', 'array', 'min:2', 'max:250'],
            'participant_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'confirmed_real' => ['accepted'],
            'confirmed_consent' => ['accepted'],
            'seed' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,40}$/D'],
            'top_k' => ['required', 'integer', 'in:5,10,15,20'],
            'threshold' => ['required', 'integer', 'between:7,9'],
        ]);
        $ids = array_map('intval', $validated['participant_ids']);
        $allEligible = $this->eligibleUserQuery()->select('u.id')
            ->groupBy('u.id')->havingRaw('COUNT(*) >= 5')->pluck('u.id')->map(static fn ($i): int => (int)$i)->all();
        try {
            RealCohortV21::validateSelection($ids, $allEligible);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['participant_ids' => $e->getMessage()]);
        }

        $catalog = Anime::publicVisible()->with(['genres', 'themes', 'studios'])
            ->orderBy('id')->limit(2001)->get();
        if ($catalog->count() < 2 || $catalog->count() > 2000) {
            throw ValidationException::withMessages(['experiment' => 'Evaluator memerlukan 2–2.000 anime publik.']);
        }
        $vectors = ResearchContentVectors::fromCatalog($catalog);
        $dbRows = $this->eligibleUserQuery()->whereIn('u.id', $ids)
            ->orderBy('r.user_id')->orderBy('r.anime_id')->limit(200001)
            ->get(['r.user_id', 'r.anime_id', 'r.rating']);
        if ($dbRows->count() > 200000) {
            throw ValidationException::withMessages(['experiment' => 'Batas 200.000 rating tercapai. Gunakan pipeline batch.']);
        }
        $rows = $dbRows->map(static fn ($row): array => [
            'user_id' => (int) $row->user_id,
            'anime_id' => (int) $row->anime_id,
            'rating' => (int) $row->rating,
        ])->all();
        $rowIds = array_unique(array_column($rows, 'user_id'));
        if (count($rowIds) !== count($ids)) {
            throw ValidationException::withMessages(['participant_ids' => 'Sebagian akun terpilih tidak lagi memiliki rating valid. Muat ulang halaman.']);
        }

        try {
            $inspection = RealCohortV21::inspect($rows, $catalog->pluck('id')->all());
            $split = RatingHoldoutSplitter::split($rows, $validated['seed'], 0.20, 5, 3, 1);
            if (!$split['test']) throw new InvalidArgumentException('Tidak ada rating TEST untuk kohort ini; tambah rating responden nyata.');
            $config = $engine->config();
            $config = array_intersect_key($config, array_fill_keys([
                'neighbors_k', 'min_common_ratings', 'shrinkage_lambda', 'base_cf_weight',
                'minimum_ratings_for_full_cf', 'minimum_neighbors_for_full_cf',
            ], true));
            $evaluation = OfflineResearchEvaluator::evaluate($split['train'], $split['test'], $vectors,
                $config, (int) $validated['top_k'], (int) $validated['threshold']);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['experiment' => $e->getMessage()]);
        }

        // HMAC prevents disclosure of the selected IDs/rating matrix through a plain fingerprint.
        $secret = (string) config('app.key');
        $fingerprint = hash_hmac('sha256', json_encode([$rows, $vectors, $config], JSON_THROW_ON_ERROR), $secret);
        $report = [
            'type' => 'ADMIN_DECLARED_REAL_COHORT_EXPLORATORY',
            'schema_version' => 1,
            'created_at' => now()->toIso8601String(),
            'provenance' => [
                'selection' => 'Admin manually attested which accounts are real, non-demo participants',
                'consent' => 'Admin attested consent for research use; not independently verified by software',
                'data_source' => 'live user_ratings from explicitly selected accounts; no synthetic rows',
                'fingerprint_hmac_sha256' => $fingerprint,
                'production_config_used' => $config,
            ],
            'cohort' => $inspection,
            'split' => $split['stats'],
            'top_k' => (int) $validated['top_k'],
            'relevance_threshold' => (int) $validated['threshold'],
            'evaluation' => $evaluation,
            'warnings' => array_values(array_unique(array_merge($inspection['warnings'], $evaluation['warnings'] ?? [], [
                'Pengujian ini eksploratif, bukan bukti performa final independen.',
                'Data lama dapat berasal dari seeding/demo; pemilihan responden nyata dan persetujuan tetap tanggung jawab Admin.',
                'Holdout acak per User, bukan evaluasi kronologis. TEST jangan digunakan berulang untuk memilih parameter.',
            ]))),
        ];
        $path = $this->reportPath($request);
        File::ensureDirectoryExists(dirname($path), 0700, true);
        File::replace($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return redirect()->route('admin.real-cohort-v21.index')->with('success',
            'Evaluasi kohort selesai. Hanya laporan agregat disimpan; rating dan model produksi tidak diubah.');
    }

    public function report(Request $request)
    {
        $report = $this->loadReport($request);
        abort_unless($report !== null, 404);
        return response()->json($report, 200, [
            'Content-Disposition' => 'attachment; filename="NOCTURNE_ADMIN_DECLARED_REAL_COHORT_v21.json"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function csv(Request $request)
    {
        $report = $this->loadReport($request);
        abort_unless($report !== null, 404);
        return response()->streamDownload(static function () use ($report): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['dataset_type', 'method', 'metric', 'value', 'top_k', 'threshold'], ',', '"', '');
            foreach (($report['evaluation']['method_metrics'] ?? []) as $method => $metrics) {
                foreach (['precision_at_k', 'recall_at_k', 'ndcg_at_k', 'coverage_at_k', 'mae', 'rmse', 'ranking_users_evaluated'] as $metric) {
                    fputcsv($out, ['ADMIN_DECLARED_REAL_COHORT_EXPLORATORY', $method, $metric,
                        $metrics[$metric] ?? '', $report['top_k'], $report['relevance_threshold']], ',', '"', '');
                }
            }
            fclose($out);
        }, 'NOCTURNE_ADMIN_DECLARED_REAL_COHORT_v21.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
