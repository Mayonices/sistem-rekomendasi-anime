<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Services\Research\HyperparameterSweepV19;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\ResearchContentVectors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Admin-only offline research. Reads v16 and v18 snapshot files and public anime metadata.
 * Writes only storage/app/research/v19-hyperparameters/admin-{ID}.json.
 * No writes to application tables, no production recommender rebuilds.
 */
final class HyperparameterV19Controller extends Controller
{
    private function path(Request $request, string $version): string
    {
        $id = (int) $request->user()->id;
        return match ($version) {
            'v16' => storage_path("app/research/v16-synthetic/admin-$id.json"),
            'v18' => storage_path("app/research/v18-hybrid-weights/admin-$id.json"),
            'v19' => storage_path("app/research/v19-hyperparameters/admin-$id.json"),
            default => throw new \InvalidArgumentException('Jenis laporan tidak valid.'),
        };
    }

    private function read(?string $path): ?array
    {
        if ($path === null || !is_file($path)) return null;
        try {
            $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            abort(422, 'Berkas penelitian tidak valid. Silakan buat ulang eksperimennya.');
        }
        if (!is_array($data)) abort(422, 'Format berkas penelitian tidak valid.');
        return $data;
    }

    private function sourceMatched(?array $source, ?array $report): bool
    {
        return $source !== null && $report !== null
            && is_string($source['fingerprint'] ?? null)
            && is_string($report['source_fingerprint'] ?? null)
            && hash_equals($source['fingerprint'], $report['source_fingerprint']);
    }

    private function v18Weight(?array $v18): ?float
    {
        $value = $v18['sweep']['selected']['base_cf_weight'] ?? null;
        if (!is_numeric($value)) return null;
        $weight = (float) $value;
        return is_finite($weight) && $weight >= 0 && $weight <= 1 ? $weight : null;
    }

    public function index(Request $request)
    {
        $source = $this->read($this->path($request, 'v16'));
        $v18 = $this->read($this->path($request, 'v18'));
        $saved = $this->read($this->path($request, 'v19'));
        $compatibleV18 = $this->sourceMatched($source, $v18) && $this->v18Weight($v18) !== null;
        $weight = $compatibleV18 ? $this->v18Weight($v18) : null;
        $isCurrent = $this->sourceMatched($source, $saved)
            && $weight !== null
            && isset($saved['frozen_v18_cf_weight'])
            && abs((float)$saved['frozen_v18_cf_weight'] - $weight) < 1e-8;
        return Inertia::render('admin/hyperparameters-v19', [
            'source' => $source ? [
                'seed' => $source['seed'] ?? null,
                'summary' => $source['summary'] ?? null,
                'split' => $source['split'] ?? null,
                'fingerprint' => $source['fingerprint'] ?? null,
            ] : null,
            'v18' => $compatibleV18 ? [
                'base_cf_weight' => $weight,
                'selected_ndcg_at_k' => $v18['sweep']['selected']['ndcg_at_k'] ?? null,
            ] : null,
            'report' => $isCurrent ? $saved : null,
            'outdated' => $saved !== null && !$isCurrent,
        ]);
    }

    public function store(Request $request)
    {
        $source = $this->read($this->path($request, 'v16'));
        $v18 = $this->read($this->path($request, 'v18'));
        if (!$source || ($source['type'] ?? null) !== 'SYNTHETIC_ONLY' ||
            (int)($source['schema_version'] ?? 0) !== 1 ||
            !is_array($source['rows'] ?? null) || !$source['rows'] ||
            !is_array($source['catalog'] ?? null) || !$source['catalog'] ||
            !is_array($source['configuration'] ?? null) || !$source['configuration'] ||
            !is_string($source['seed'] ?? null) ||
            !is_string($source['fingerprint'] ?? null)) {
            throw ValidationException::withMessages([
                'experiment' => 'Dataset v16 belum tersedia. Jalankan Synthetic Research Lab terlebih dahulu.',
            ]);
        }
        if (!$this->sourceMatched($source, $v18) || $this->v18Weight($v18) === null) {
            throw ValidationException::withMessages([
                'experiment' => 'Jalankan eksperimen bobot v18 pada snapshot v16 yang sama terlebih dahulu.',
            ]);
        }
        if (count($source['rows']) > 1200 || count($source['catalog']) > 150) {
            throw ValidationException::withMessages([
                'experiment' => 'Eksperimen interaktif v19 dibatasi 1.200 rating sintetis dan 150 anime. Gunakan simulasi lebih kecil.',
            ]);
        }
        $items = Anime::publicVisible()->with(['genres', 'themes', 'studios'])->orderBy('id')->limit(301)->get();
        $catalog = $items->map(fn($anime) => [
            'id' => (int) $anime->id,
            'title' => (string) $anime->title_romaji,
            'genres' => $anime->genres->pluck('slug')->map(fn($slug) => (string)$slug)->sort()->values()->all(),
        ])->all();
        $vectors = ResearchContentVectors::fromCatalog($items);
        $currentFingerprint = hash('sha256', json_encode([
            $catalog, $vectors, $source['rows'], $source['configuration'],
        ], JSON_THROW_ON_ERROR));
        if (!hash_equals($source['fingerprint'], $currentFingerprint)) {
            throw ValidationException::withMessages([
                'experiment' => 'Katalog atau data snapshot berubah. Buat simulasi v16 dan eksperimen v18 baru terlebih dahulu.',
            ]);
        }
        try {
            $outer = RatingHoldoutSplitter::split($source['rows'], $source['seed'], .20, 5, 3, 1);
            if ((int)($source['split']['train_ratings'] ?? -1) !== count($outer['train']) ||
                (int)($source['split']['test_ratings'] ?? -1) !== count($outer['test'])) {
                throw new \InvalidArgumentException('Snapshot TRAIN/TEST v16 tidak konsisten.');
            }
            // The v16 TEST is never passed to the experiment engine.
            $folds = count($source['rows']) <= 1200 ? 3 : 1;
            $results = HyperparameterSweepV19::run(
                $outer['train'], $vectors, $source['configuration'], $source['seed'],
                $this->v18Weight($v18), $folds, 8
            );
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['experiment' => $e->getMessage()]);
        }
        $report = [
            'type' => 'SYNTHETIC_HYPERPARAM_VALIDATION_ONLY',
            'schema_version' => 1,
            'created_at' => now()->toIso8601String(),
            'source_fingerprint' => $source['fingerprint'],
            'source_seed' => $source['seed'],
            'source_users' => (int)($source['summary']['users'] ?? 0),
            'source_anime' => count($catalog),
            'source_ratings' => count($source['rows']),
            'frozen_v18_cf_weight' => $this->v18Weight($v18),
            'outer_split' => [
                'train_ratings' => count($outer['train']),
                'reserved_test_ratings' => count($outer['test']),
            ],
            'experiment' => $results,
            'warning' => 'Hanya validasi sintetis. TEST v16 sudah pernah ditinjau. Jangan mengklaim peningkatan final independen atau performa pengguna nyata.',
        ];
        $path = $this->path($request, 'v19');
        File::ensureDirectoryExists(dirname($path), 0700, true);
        File::replace($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        return redirect()->route('admin.hyper-v19.index')
            ->with('success', 'Eksperimen v19 selesai. Parameter produksi tidak diubah.');
    }

    private function verifiedReport(Request $request): array
    {
        $source = $this->read($this->path($request, 'v16'));
        $v18 = $this->read($this->path($request, 'v18'));
        $v19 = $this->read($this->path($request, 'v19'));
        abort_unless($this->sourceMatched($source, $v18) && $this->sourceMatched($source, $v19) &&
            $this->v18Weight($v18) !== null &&
            isset($v19['frozen_v18_cf_weight']) &&
            abs((float)$v19['frozen_v18_cf_weight'] - $this->v18Weight($v18)) < 1e-8, 404);
        return $v19;
    }

    public function report(Request $request)
    {
        return response()->json($this->verifiedReport($request), 200, [
            'Content-Disposition' => 'attachment; filename="NOCTURNE_SYNTHETIC_HYPERPARAM_v19.json"',
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function csv(Request $request)
    {
        $report = $this->verifiedReport($request);
        return response()->streamDownload(static function () use ($report): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['dataset_type', 'section', 'parameter', 'value', 'top_k',
                'precision', 'recall', 'ndcg', 'coverage', 'evaluated_user_folds', 'selected'], ',', '"', '');
            foreach ($report['experiment']['stages'] as $stage) {
                foreach ($stage['results'] as $row) {
                    fputcsv($file, ['SYNTHETIC_VALIDATION_ONLY', 'parameter_search', $stage['parameter'],
                        $row['value'], 10, $row['precision_at_k'], $row['recall_at_k'],
                        $row['ndcg_at_k'], $row['coverage_at_k'], $row['evaluated_user_folds'],
                        $row['value'] == $stage['selected_value'] ? 'YES' : 'NO'], ',', '"', '');
                }
            }
            foreach ($report['experiment']['top_k_sensitivity'] as $row) {
                foreach (['original', 'v18_weight_only', 'tuned'] as $key) {
                    $metrics = $row[$key];
                    fputcsv($file, ['SYNTHETIC_VALIDATION_ONLY', 'top_k_sensitivity',
                        $key, $key, $row['top_k'], $metrics['precision_at_k'], $metrics['recall_at_k'],
                        $metrics['ndcg_at_k'], $metrics['coverage_at_k'], $metrics['evaluated_user_folds'],
                        'N/A'], ',', '"', '');
                }
            }
            fclose($file);
        }, 'NOCTURNE_SYNTHETIC_HYPERPARAM_v19.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store',
        ]);
    }
}
