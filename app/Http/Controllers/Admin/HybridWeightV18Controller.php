<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Services\Research\HybridWeightSweepV18;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\ResearchContentVectors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Read-only to the application DB; writes only a per-admin synthetic experiment JSON. */
final class HybridWeightV18Controller extends Controller
{
    private function syntheticPath(Request $request): string
    {
        return storage_path('app/research/v16-synthetic/admin-'.(int)$request->user()->id.'.json');
    }

    private function experimentPath(Request $request): string
    {
        return storage_path('app/research/v18-hybrid-weights/admin-'.(int)$request->user()->id.'.json');
    }

    private function readJson(string $path): ?array
    {
        if (!is_file($path)) return null;
        try {
            $data = json_decode(File::get($path),true,512,JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            abort(422,'Berkas penelitian tidak valid. Unduh backup atau buat ulang simulasi v16.');
        }
        if (!is_array($data)) abort(422,'Format berkas penelitian tidak valid.');
        return $data;
    }

    public function index(Request $request)
    {
        $batch = $this->readJson($this->syntheticPath($request));
        $report = $this->readJson($this->experimentPath($request));
        $current = $batch && isset($batch['fingerprint']) ? (string)$batch['fingerprint'] : null;
        $match = $report && $current && hash_equals((string)($report['source_fingerprint'] ?? ''),$current);
        return Inertia::render('admin/hybrid-weights-v18', [
            'source' => $batch ? [
                'seed'=>$batch['seed'] ?? null,
                'fingerprint'=>$current,
                'created_at'=>$batch['created_at'] ?? null,
                'summary'=>$batch['summary'] ?? null,
                'split'=>$batch['split'] ?? null,
                'baseline'=>$batch['evaluation']['method_metrics']['hybrid'] ?? null,
            ] : null,
            'report' => $match ? $report : null,
            'outdated' => (bool)($report && !$match),
        ]);
    }

    public function store(Request $request)
    {
        $batch = $this->readJson($this->syntheticPath($request));
        if (!$batch || ($batch['type'] ?? null)!=='SYNTHETIC_ONLY' ||
            (int)($batch['schema_version'] ?? 0)!==1 ||
            empty($batch['rows']) || empty($batch['catalog']) ||
            empty($batch['configuration']) || empty($batch['fingerprint']) ||
            empty($batch['seed']) || empty($batch['split'])) {
            throw ValidationException::withMessages([
                'experiment'=>'Simulasi v16 tidak ditemukan atau tidak valid. Jalankan Synthetic Research Lab terlebih dahulu.',
            ]);
        }
        if (count($batch['rows']) > 5000 || count($batch['catalog']) > 150) {
            throw ValidationException::withMessages([
                'experiment'=>'Eksperimen interaktif v18 dibatasi 5.000 rating dan 150 anime. Buat simulasi v16 yang lebih kecil.',
            ]);
        }

        $items = Anime::publicVisible()->with(['genres','themes','studios'])->orderBy('id')->limit(301)->get();
        $catalog = $items->map(fn($a)=>[
            'id'=>(int)$a->id,
            'title'=>(string)$a->title_romaji,
            'genres'=>$a->genres->pluck('slug')->map(fn($s)=>(string)$s)->sort()->values()->all(),
        ])->all();
        $vectors = ResearchContentVectors::fromCatalog($items);
        $check = hash('sha256',json_encode([
            $catalog, $vectors, $batch['rows'], $batch['configuration']
        ],JSON_THROW_ON_ERROR));
        if (!hash_equals((string)$batch['fingerprint'],$check)) {
            throw ValidationException::withMessages([
                'experiment'=>'Katalog, metadata atau snapshot v16 telah berubah. Buat simulasi v16 baru agar eksperimen menggunakan data konsisten.',
            ]);
        }
        try {
            // EXACT same v16 outer holdout. Its TEST is deliberately never used
            // by the sweep, to avoid tuning on previously-inspected test labels.
            $outer = RatingHoldoutSplitter::split($batch['rows'],(string)$batch['seed'],0.20,5,3,1);
            if (count($outer['train']) !== (int)($batch['split']['train_ratings'] ?? -1) ||
                count($outer['test']) !== (int)($batch['split']['test_ratings'] ?? -1)) {
                throw new \InvalidArgumentException('Snapshot pembagian TRAIN/TEST v16 tidak konsisten.');
            }
            $folds = count($batch['rows']) <= 1200 ? 3 : 1;
            $result = HybridWeightSweepV18::run(
                $outer['train'],$vectors,$batch['configuration'],(string)$batch['seed'],10,8,$folds
            );
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['experiment'=>$e->getMessage()]);
        }
        $report = [
            'type'=>'SYNTHETIC_VALIDATION_ONLY',
            'schema_version'=>1,
            'created_at'=>now()->toIso8601String(),
            'source_fingerprint'=>(string)$batch['fingerprint'],
            'source_seed'=>(string)$batch['seed'],
            'source_created_at'=>$batch['created_at'] ?? null,
            'source_users'=>(int)($batch['summary']['users'] ?? 0),
            'source_anime'=>count($catalog),
            'source_ratings'=>count($batch['rows']),
            'outer_split'=>[
                'train_ratings'=>count($outer['train']),
                'reserved_test_ratings'=>count($outer['test']),
            ],
            'original_config'=>$batch['configuration'],
            'sweep'=>$result,
            'warning'=>'Hasil validasi sintetis saja. TEST v16 tidak digunakan dalam pemilihan bobot dan sebelumnya sudah pernah ditinjau. Jangan klaim evaluasi final independen.',
        ];
        $path = $this->experimentPath($request);
        File::ensureDirectoryExists(dirname($path),0700,true);
        File::replace($path,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return redirect()->route('admin.hybrid-v18.index')
            ->with('success','Eksperimen validasi bobot selesai. Model online, User dan rating asli tidak diubah.');
    }

    public function report(Request $request)
    {
        $report = $this->readJson($this->experimentPath($request));
        $batch = $this->readJson($this->syntheticPath($request));
        abort_unless($report && $batch &&
            hash_equals((string)($report['source_fingerprint'] ?? ''),(string)($batch['fingerprint'] ?? '')),404);
        return response()->json($report,200,[
            'Content-Disposition'=>'attachment; filename="NOCTURNE_SYNTHETIC_VALIDATION_v18.json"',
            'Cache-Control'=>'no-store',
        ],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    }

    public function csv(Request $request)
    {
        $report = $this->readJson($this->experimentPath($request));
        $batch = $this->readJson($this->syntheticPath($request));
        abort_unless($report && $batch &&
            hash_equals((string)($report['source_fingerprint'] ?? ''),(string)($batch['fingerprint'] ?? '')),404);
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output','w');
            fputcsv($out,[
                'dataset_type','cf_base_weight','cbf_base_weight','precision_at_10',
                'recall_at_10','ndcg_at_10','coverage_at_10','ndcg_fold_std',
                'evaluated_user_folds','validation_folds','selected_by_validation'
            ],',','"','');
            foreach ($report['sweep']['results'] as $row) {
                fputcsv($out,[
                    'SYNTHETIC_VALIDATION_ONLY',$row['base_cf_weight'],$row['cbf_base_weight'],
                    $row['precision_at_k'],$row['recall_at_k'],$row['ndcg_at_k'],
                    $row['coverage_at_k'],$row['ndcg_fold_std'],
                    $row['evaluated_user_folds'],$row['validation_folds'],
                    $row['base_cf_weight'] === $report['sweep']['selected']['base_cf_weight'] ? 'YES':'NO',
                ],',','"','');
            }
            fclose($out);
        },'NOCTURNE_SYNTHETIC_VALIDATION_v18.csv',[
            'Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'no-store',
        ]);
    }
}
