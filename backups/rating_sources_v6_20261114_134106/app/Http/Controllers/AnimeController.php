<?php
namespace App\Http\Controllers;
use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
class AnimeController extends Controller {
    public function index(Request $request): Response {
        $filters=$request->validate(['q'=>'nullable|string|max:100','genre'=>'nullable|string|max:110',
            'year'=>'nullable|integer|between:1950,2100','sort'=>'nullable|in:popular,score,newest,title']);
        $query=Anime::publicVisible()->with('genres');
        if(!empty($filters['q'])) {
            $q=$filters['q'];$query->where(fn($qb)=>$qb->where('title_romaji','like','%'.$q.'%')
                ->orWhere('title_english','like','%'.$q.'%'));
        }
        if(!empty($filters['genre'])) $query->whereHas('genres',fn($g)=>$g->where('slug',$filters['genre']));
        if(!empty($filters['year'])) $query->where('season_year',$filters['year']);
        match($filters['sort']??'popular') {
            'score'=>$query->orderByDesc('community_rating')->orderByDesc('community_rating_count'),
            'newest'=>$query->orderByDesc('created_at'),
            'title'=>$query->orderBy('title_romaji'),
            default=>$query->orderByDesc('community_rating_count')->orderByDesc('external_score'),
        };
        return Inertia::render('browse', [
            'anime'=>$query->paginate(12)->withQueryString(),
            'genres'=>Genre::where('is_active',true)->orderBy('name')->get(['id','name','slug']),
            'filters'=>[
                'q' => $filters['q'] ?? '',
                'genre' => $filters['genre'] ?? '',
                'year' => $filters['year'] ?? null,
                'sort' => $filters['sort'] ?? 'popular',
            ],
        ]);
    }
    public function show(Request $request, Anime $anime): Response {
        abort_unless($anime->is_published && !$anime->is_adult && in_array($anime->audience_rating,['GENERAL','TEEN'],true),404);
        $anime->load(['genres','themes','studios']);
        $user=$request->user();$rating=null;$list=null;$favorite=false;
        if($user && $user->role==='user') {
            $rating=$user->ratings()->where('anime_id',$anime->id)->value('rating');
            $list=\Illuminate\Support\Facades\DB::table('user_anime_lists')->where('user_id',$user->id)->where('anime_id',$anime->id)->value('status');
            $favorite=\Illuminate\Support\Facades\DB::table('user_favorites')->where('user_id',$user->id)->where('anime_id',$anime->id)->exists();
        }
        return Inertia::render('anime/show',compact('anime','rating','list','favorite'));
    }
}
