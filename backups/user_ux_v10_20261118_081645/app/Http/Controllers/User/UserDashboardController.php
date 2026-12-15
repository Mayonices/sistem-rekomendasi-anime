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

        $excludedRatings = DB::table('user_ratings')->where('user_id', $user->id)->select('anime_id');
        $excludedFeedback = DB::table('user_anime_feedback')->where('user_id', $user->id)->select('anime_id');
        // Respons langsung aman terhadap rating/hide yang baru saja disimpan,
        // walaupun pekerjaan recompute di antrean belum selesai.
        $recommendations = Recommendation::where('user_id', $user->id)
            ->whereNotIn('anime_id', $excludedRatings)
            ->whereNotIn('anime_id', $excludedFeedback)
            ->whereHas('anime', fn ($query) => $query->publicVisible())
            ->with(['anime' => fn ($query) => $query->publicVisible()->with('genres')])
            ->orderBy('rank_position')->limit(4)->get();

        $suggestions = collect();
        if ($recommendations->isEmpty()) {
            $suggestions = Anime::publicVisible()
                ->whereNotIn('id', $excludedRatings)
                ->whereNotIn('id', $excludedFeedback)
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
