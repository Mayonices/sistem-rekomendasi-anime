<?php
namespace App\Http\Controllers\User;
use App\Http\Controllers\Controller;
use App\Models\Recommendation;
use App\Services\Recommendation\HybridRecommender;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
class RecommendationController extends Controller {
    public function index(Request $request,HybridRecommender $engine): Response {
        abort_unless($request->user()->role==='user',403);
        $user=$request->user();
        if (!$user->recommendations()->exists()) $engine->generateForUser($user);
        $rows=Recommendation::where('user_id',$user->id)
            ->whereHas('anime',fn($q)=>$q->publicVisible())
            ->with(['anime.genres'])->orderBy('rank_position')->limit(20)->get();
        return Inertia::render('me/recommendations',[
            'recommendations'=>$rows,
            'ratingCount'=>$user->ratings()->count(),
            'genreCount'=>$user->genres()->count(),
        ]);
    }
}
