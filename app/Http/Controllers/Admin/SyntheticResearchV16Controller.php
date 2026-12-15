<?php

declare(strict_types=1);
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Services\Recommendation\HybridRecommender;
use App\Services\Research\SyntheticDatasetV16;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\OfflineResearchEvaluator;
use App\Services\Research\ResearchContentVectors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

final class SyntheticResearchV16Controller extends Controller
{
    private function path(Request $request): string
    {
        return storage_path('app/research/v16-synthetic/admin-'.(int)$request->user()->id.'.json');
    }
    private function load(Request $request): ?array
    {
        $path = $this->path($request);
        if (!is_file($path)) return null;
        return json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
    }
    public function index(Request $request)
    {
        $batch = $this->load($request);
        if ($batch) unset($batch['rows']);
        return Inertia::render('admin/simulation-v16', ['batch'=>$batch,'catalogCount'=>Anime::publicVisible()->count()]);
    }
    public function store(Request $request, HybridRecommender $engine)
    {
        $values = $request->validate([
            'users'=>'required|integer|min:5|max:100','per_user'=>'required|integer|min:5|max:100',
            'seed'=>['required','string','regex:/^[A-Za-z0-9_-]{1,40}$/D'],
        ]);
        $items = Anime::publicVisible()->with(['genres','themes','studios'])->orderBy('id')->limit(301)->get();
        $catalog = $items->map(fn($a)=>['id'=>(int)$a->id,'title'=>(string)$a->title_romaji,
            'genres'=>$a->genres->pluck('slug')->map(fn($s)=>(string)$s)->sort()->values()->all()])->all();
        try {
            $data = SyntheticDatasetV16::generate($catalog,(int)$values['users'],(int)$values['per_user'],$values['seed']);
            $vectors = ResearchContentVectors::fromCatalog($items);
            $split = RatingHoldoutSplitter::split($data['rows'],$values['seed'],.20,5,3,1);
            $config = $engine->config();
            $usedConfig = array_intersect_key($config,array_flip(['neighbors_k','min_common_ratings','shrinkage_lambda','base_cf_weight','minimum_ratings_for_full_cf','minimum_neighbors_for_full_cf']));
            $evaluation = $split['test'] ? OfflineResearchEvaluator::evaluate($split['train'],$split['test'],$vectors,$usedConfig,10,8) : null;
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['simulation'=>$e->getMessage()]);
        }
        $batch = array_merge($data,['type'=>'SYNTHETIC_ONLY','schema_version'=>1,'created_at'=>now()->toIso8601String(),
            'seed'=>$values['seed'],'catalog'=>$catalog,'split'=>$split['stats'],'evaluation'=>$evaluation,
            'configuration'=>$usedConfig,'top_k'=>10,'relevance_threshold'=>8,'test_ratio_target'=>.20,
            'fingerprint'=>hash('sha256',json_encode([$catalog,$vectors,$data['rows'],$usedConfig],JSON_THROW_ON_ERROR))]);
        $path = $this->path($request);
        File::ensureDirectoryExists(dirname($path),0700,true);
        File::replace($path,json_encode($batch,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return redirect()->route('admin.simulation-v16.index')->with('success','Simulasi sintetis selesai. Data utama tidak diubah.');
    }
    public function destroy(Request $request)
    {
        $path = $this->path($request);
        if (is_file($path) && !File::delete($path)) abort(500,'Gagal menghapus berkas simulasi.');
        return redirect()->route('admin.simulation-v16.index')->with('success','Simulasi dihapus. Data utama tetap aman.');
    }
    public function ratings(Request $request)
    {
        $batch = $this->load($request); abort_unless($batch,404);
        return response()->streamDownload(function() use($batch) {
            $out = fopen('php://output','w');
            fputcsv($out,['dataset_type','synthetic_user_id','catalog_anime_id','rating'],',','"','');
            foreach ($batch['rows'] as $r) fputcsv($out,['SYNTHETIC_ONLY',sprintf('SIM-%03d',$r['user_id']),$r['anime_id'],$r['rating']],',','"','');
            fclose($out);
        },'NOCTURNE_SYNTHETIC_ONLY_ratings.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'no-store']);
    }
    public function report(Request $request)
    {
        $batch = $this->load($request); abort_unless($batch,404);
        unset($batch['rows']);
        return response()->json($batch,200,['Content-Disposition'=>'attachment; filename="NOCTURNE_SYNTHETIC_ONLY_report.json"','Cache-Control'=>'no-store'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    }
}
