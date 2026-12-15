<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Research\ResearchResultsV20;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

/**
 * Read-only admin research summary. Never saves reports, invokes the
 * recommendation engine, dispatches a job, or updates application tables.
 */
final class ResearchResultsV20Controller extends Controller
{
    private function read(Request $request, string $version): ?array
    {
        $relative = match ($version) {
            'v16' => 'v16-synthetic',
            'v18' => 'v18-hybrid-weights',
            'v19' => 'v19-hyperparameters',
            default => throw new \InvalidArgumentException('Versi laporan tidak dikenal.'),
        };
        $id = (int) $request->user()->id;
        $path = storage_path("app/research/{$relative}/admin-{$id}.json");
        if (!is_file($path)) return null;
        try {
            $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            abort(422, "Berkas laporan {$version} rusak atau tidak valid. Jalankan ulang eksperimen terkait.");
        }
        if (!is_array($data)) abort(422, "Struktur laporan {$version} tidak valid.");
        return $data;
    }

    private function summary(Request $request): array
    {
        return ResearchResultsV20::compile(
            $this->read($request, 'v16'),
            $this->read($request, 'v18'),
            $this->read($request, 'v19')
        );
    }

    public function index(Request $request)
    {
        return Inertia::render('admin/research-results-v20', [
            'report' => $this->summary($request),
        ]);
    }

    public function json(Request $request)
    {
        return response()->json($this->summary($request), 200, [
            'Content-Disposition' => 'attachment; filename="NOCTURNE_SYNTHETIC_RESEARCH_RESULTS_v20.json"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function csv(Request $request)
    {
        $rows = ResearchResultsV20::csvRows($this->summary($request));
        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            // BOM helps Excel recognise Indonesian text in CSV.
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                // Prevent spreadsheet formula execution in string-valued cells.
                $safe = array_map(static function ($cell) {
                    if (is_string($cell) && preg_match('/^[\s]*[=+@\-]/u', $cell)) {
                        return "'".$cell;
                    }
                    return $cell;
                }, $row);
                fputcsv($out, $safe, ',', '"', '');
            }
            fclose($out);
        }, 'NOCTURNE_SYNTHETIC_RESEARCH_RESULTS_v20.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function markdown(Request $request)
    {
        $report = $this->summary($request);
        $dataset = $report['dataset'] ?? null;
        $lines = [
            '# Ringkasan Eksplorasi NOCTURNE v16–v19',
            '',
            '> DATA SINTETIS / EKSPLORASI. Bukan hasil responden nyata atau pengujian final independen.',
            '',
            '## Dataset dan pembagian data',
        ];
        if ($dataset === null) {
            $lines[] = 'Belum ada snapshot v16 yang dapat dibaca.';
        } else {
            $lines[] = sprintf('Simulasi: %d dummy User, %d anime, %d rating (seed %s).',
                $dataset['users'], $dataset['anime'], $dataset['ratings'], $dataset['seed']);
            $lines[] = sprintf('Pembagian utama: %d TRAIN, %d TEST. Kepadatan matriks %.2f%%.',
                $dataset['train_ratings'], $dataset['test_ratings'], (float)($dataset['density'] ?? 0) * 100);
        }
        $lines[] = '';
        $lines[] = '## Evaluasi awal v16 (OUTER TEST, sudah pernah ditinjau)';
        if (!isset($report['holdout']['methods'])) {
            $lines[] = 'Belum tersedia.';
        } else {
            $lines[] = '| Metode | Precision@10 | Recall@10 | NDCG@10 | Coverage@10 |';
            $lines[] = '|---|---:|---:|---:|---:|';
            foreach ($report['holdout']['methods'] as $name => $metrics) {
                $fmt = static fn($v) => $v === null ? 'N/A' : number_format((float)$v, 4, '.', '');
                $lines[] = '| '.strtoupper($name).' | '.$fmt($metrics['precision_at_k']).' | '.$fmt($metrics['recall_at_k']).' | '.$fmt($metrics['ndcg_at_k']).' | '.$fmt($metrics['coverage_at_k']).' |';
            }
        }
        $lines[] = '';
        $lines[] = '## Perbandingan validasi internal v18–v19 (TRAIN saja)';
        if (empty($report['validation_comparison']['rows'])) {
            $lines[] = 'Belum tersedia.';
        } else {
            $lines[] = '| Konfigurasi | Precision@10 | Recall@10 | NDCG@10 | Coverage@10 |';
            $lines[] = '|---|---:|---:|---:|---:|';
            foreach ($report['validation_comparison']['rows'] as $row) {
                $fmt = static fn($v) => $v === null ? 'N/A' : number_format((float)$v, 4, '.', '');
                $lines[] = '| '.$row['name'].' | '.$fmt($row['precision_at_k']).' | '.$fmt($row['recall_at_k']).' | '.$fmt($row['ndcg_at_k']).' | '.$fmt($row['coverage_at_k']).' |';
            }
        }
        if (isset($report['hyperparameter_experiment']['selected'])) {
            $selected = $report['hyperparameter_experiment']['selected'];
            $lines[] = '';
            $lines[] = 'Parameter terpilih (validasi sintetis): bobot dasar CF '.($selected['cf_weight'] * 100).
                '%, neighbors_k '.$selected['neighbors_k'].', min_common_ratings '.$selected['min_common_ratings'].
                ', shrinkage_lambda '.$selected['shrinkage_lambda'].'.';
        }
        $lines[] = '';
        $lines[] = '## Keterbatasan';
        foreach ($report['methodology'] as $text) $lines[] = '- '.$text;
        $lines[] = '';
        $lines[] = 'Sumber: snapshot eksperimen lokal NOCTURNE v16, v18, v19 pada akun Admin yang mengunduh.';
        $body = implode("\n", $lines)."\n";
        return response($body, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="NOCTURNE_SYNTHETIC_RESEARCH_SUMMARY_v20.md"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
