<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user', 403);

        $ratingCount = $user->ratings()->count();
        $listCount = DB::table('user_anime_lists')->where('user_id', $user->id)->count();
        $favoriteCount = DB::table('user_favorites')->where('user_id', $user->id)->count();
        $genreCount = DB::table('user_genre_preferences')->where('user_id', $user->id)->count();

        $latestRatings = $user->ratings()
            ->with(['anime' => fn ($query) => $query->publicVisible()->select('id', 'slug', 'title_romaji')])
            ->latest('updated_at')
            ->limit(5)->get()
            ->filter(fn ($item) => $item->anime !== null)->values();

        $recommendations = Recommendation::where('user_id', $user->id)
            ->whereHas('anime', fn ($query) => $query->publicVisible())
            ->with(['anime' => fn ($query) => $query->publicVisible()->with('genres')])
            ->orderBy('rank_position')->limit(4)->get();

        $suggestions = collect();
        if ($recommendations->isEmpty()) {
            $ratedAnimeIds = $user->ratings()->pluck('anime_id');
            $suggestions = Anime::publicVisible()
                ->whereNotIn('id', $ratedAnimeIds)
                ->with('genres')
                ->orderByDesc('community_rating_count')
                ->orderByDesc('external_score')
                ->limit(4)->get();
        }

        return Inertia::render('user/dashboard', [
            'stats' => [
                'ratings' => $ratingCount,
                'watchlist' => $listCount,
                'favorites' => $favoriteCount,
                'genres' => $genreCount,
            ],
            'latestRatings' => $latestRatings,
            'recommendations' => $recommendations,
            'suggestions' => $suggestions,
        ]);
    }
}
