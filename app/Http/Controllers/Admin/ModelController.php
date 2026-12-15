<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Jobs\RebuildRecommendations;
use App\Jobs\EvaluateRecommendations;
use App\Services\Recommendation\HybridRecommender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class ModelController extends Controller {
    public function index(HybridRecommender $engine): Response {
        return Inertia::render('admin/models',[
            'config'=>$engine->config(),
            'runs'=>DB::table('model_runs')->orderByDesc('created_at')->limit(15)->get(),
            'vectorCount'=>DB::table('anime_feature_vectors')->count(),
            'neighborCount'=>DB::table('user_similarities')->count(),
            'evaluations'=>DB::table('model_evaluations')->orderByDesc('evaluated_at')->limit(12)->get(),
        ]);
    }
    public function updateConfig(Request $request): RedirectResponse {
        $data=$request->validate([
            'neighbors_k'=>'required|integer|between:1,100',
            'min_common_ratings'=>'required|integer|between:2,20',
            'shrinkage_lambda'=>'required|numeric|between:0,100',
            'base_cf_weight'=>'required|numeric|between:0,1',
            'minimum_ratings_for_full_cf'=>'required|integer|between:1,100',
            'minimum_neighbors_for_full_cf'=>'required|integer|between:1,100',
            'top_n'=>'required|integer|between:1,100',
        ]);
        DB::transaction(function()use($data,$request){
            DB::table('site_settings')->updateOrInsert(['setting_key'=>'recommendation_config'],
                ['setting_value'=>json_encode($data,JSON_THROW_ON_ERROR),'updated_by'=>$request->user()->id,'updated_at'=>now()]);
            DB::table('admin_audit_logs')->insert(['admin_user_id'=>$request->user()->id,
                'action'=>'model.config.update','entity_type'=>'site_settings',
                'changes_json'=>json_encode($data,JSON_THROW_ON_ERROR),'created_at'=>now()]);
        });
        return back()->with('success','Parameter tersimpan. Jalankan rebuild untuk menerapkan ke seluruh user.');
    }
    public function evaluate(Request $request): RedirectResponse {
        EvaluateRecommendations::dispatch($request->user()->id);
        return back()->with('success','Evaluasi dimasukkan ke antrean worker.');
    }
    public function rebuild(Request $request): RedirectResponse {
        if (DB::table('jobs')->count()>10) return back()->withErrors(['queue'=>'Antrean terlalu panjang.']);
        RebuildRecommendations::dispatch($request->user()->id);
        return back()->with('success','Proses rebuild telah dimasukkan ke antrean. Jalankan queue:work.');
    }
}
