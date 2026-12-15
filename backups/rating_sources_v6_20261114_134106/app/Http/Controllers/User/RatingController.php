<?php
namespace App\Http\Controllers\User;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\UserRating;
use App\Services\Recommendation\HybridRecommender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class RatingController extends Controller {
    public function store(Request $request,Anime $anime,HybridRecommender $engine): RedirectResponse {
        $this->validateAccess($request,$anime);
        $validated=$request->validate(['rating'=>'required|integer|between:1,10']);
        UserRating::updateOrCreate(['user_id'=>$request->user()->id,'anime_id'=>$anime->id],['rating'=>$validated['rating']]);
        $this->refreshRating($anime);$engine->generateForUser($request->user());
        return back()->with('success','Rating berhasil disimpan. Rekomendasi diperbarui.');
    }
    public function destroy(Request $request,Anime $anime,HybridRecommender $engine): RedirectResponse {
        $this->validateAccess($request,$anime);
        UserRating::where('user_id',$request->user()->id)->where('anime_id',$anime->id)->delete();
        $this->refreshRating($anime);$engine->generateForUser($request->user());
        return back()->with('success','Rating dihapus.');
    }
    private function validateAccess(Request $request,Anime $anime): void {
        abort_unless($request->user()->role==='user',403);
        abort_unless($anime->is_published && !$anime->is_adult && in_array($anime->audience_rating,['GENERAL','TEEN'],true),404);
    }
    private function refreshRating(Anime $anime): void {
        $aggregate=DB::table('user_ratings')->where('anime_id',$anime->id)->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
        $anime->update(['community_rating_count'=>$aggregate->total,'community_rating'=>$aggregate->average?round($aggregate->average,2):null]);
    }
}
