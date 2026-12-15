<?php
namespace App\Http\Controllers\User;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Genre;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
class LibraryController extends Controller {
    public function index(Request $request): Response {
        abort_unless($request->user()->role==='user',403);
        $user=$request->user();
        $ratings=$user->ratings()->with(['anime'=>fn($q)=>$q->publicVisible()->with('genres')])->orderByDesc('updated_at')->limit(40)->get()->filter(fn($r)=>$r->anime!==null)->values();
        $lists=DB::table('user_anime_lists')->join('anime','anime.id','=','user_anime_lists.anime_id')
            ->where('user_anime_lists.user_id',$user->id)->where('anime.is_published',true)->where('anime.is_adult',false)
            ->whereIn('anime.audience_rating',['GENERAL','TEEN'])->whereNull('anime.deleted_at')
            ->orderByDesc('user_anime_lists.updated_at')
            ->get(['anime.slug','anime.title_romaji','anime.cover_url','user_anime_lists.status']);
        return Inertia::render('me/index',[
            'ratings'=>$ratings,'lists'=>$lists,'genres'=>Genre::where('is_active',true)->orderBy('name')->get(['id','name']),
            'selectedGenres'=>DB::table('user_genre_preferences')->where('user_id',$user->id)->pluck('genre_id'),
        ]);
    }
    public function store(Request $request, Anime $anime): RedirectResponse {
        $this->check($request,$anime);
        $data=$request->validate(['status'=>'required|in:planned,watching,completed,on_hold,dropped']);
        DB::table('user_anime_lists')->updateOrInsert(['user_id'=>$request->user()->id,'anime_id'=>$anime->id],
            ['status'=>$data['status'],'updated_at'=>now()]);
        return back()->with('success','Daftar tontonan diperbarui.');
    }
    public function favorite(Request $request,Anime $anime): RedirectResponse {
        $this->check($request,$anime);
        $key=['user_id'=>$request->user()->id,'anime_id'=>$anime->id];
        if (DB::table('user_favorites')->where($key)->exists()) DB::table('user_favorites')->where($key)->delete();
        else DB::table('user_favorites')->insert($key+['created_at'=>now()]);
        return back();
    }
    public function hide(Request $request,Anime $anime, RecommendationRefreshQueue $refresh): RedirectResponse {
        $this->check($request,$anime);
        DB::table('user_anime_feedback')->updateOrInsert(['user_id'=>$request->user()->id,'anime_id'=>$anime->id],
            ['feedback'=>'hide','updated_at'=>now()]);
        // Gunakan antrean; penghapusan item tersembunyi pada daftar tampilan
        // tetap dipastikan pada RecommendationController.
        $queued = $refresh->dispatch((int) $request->user()->id);
        return back()->with('success', $queued
            ? 'Anime disembunyikan. Daftar rekomendasi sedang diperbarui.'
            : 'Anime disembunyikan, tetapi refresh otomatis belum dapat dijadwalkan. Hubungi Admin.');
    }
    private function check(Request $request,Anime $anime): void {
        abort_unless($request->user()->role==='user',403);
        abort_unless($anime->is_published && !$anime->is_adult && in_array($anime->audience_rating,['GENERAL','TEEN'],true),404);
    }
}
