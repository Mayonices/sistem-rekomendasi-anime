<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Recommendation;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserDashboardController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user', 403);

        // Guide only new accounts; legacy accounts keep their existing dashboard.
        if ($user->onboarding_status === 'pending') {
            return redirect()->route('user.onboarding');
        }

        // Seluruh daftar berikut hanya memuat anime publik yang boleh ditampilkan.
        // Penilaian pribadi serta feedback "sembunyikan" tetap dihormati.
        $ratedIds = DB::table('user_ratings')
            ->where('user_id', $user->id)->select('anime_id');
        $hiddenIds = DB::table('user_anime_feedback')
            ->where('user_id', $user->id)->select('anime_id');

        $recommendations = Recommendation::query()
            ->where('user_id', $user->id)
            ->whereNotIn('anime_id', $ratedIds)
            ->whereNotIn('anime_id', $hiddenIds)
            ->whereHas('anime', fn ($q) => $q->publicVisible())
            ->with(['anime' => fn ($q) => $q->publicVisible()->with('genres')])
            ->orderBy('rank_position')
            ->limit(7)
            ->get();

        $suggestions = collect();
        if ($recommendations->isEmpty()) {
            $suggestions = Anime::query()->publicVisible()
                ->whereNotIn('id', $ratedIds)
                ->whereNotIn('id', $hiddenIds)
                ->with('genres')
                ->orderByDesc('community_rating_count')
                ->orderByDesc('id')
                ->limit(7)
                ->get();
        }

        // Hanya preferensi eksplisit User; tidak diambil dari riwayat orang lain.
        $preferredGenres = DB::table('user_genre_preferences')
            ->join('genres', 'genres.id', '=', 'user_genre_preferences.genre_id')
            ->where('user_genre_preferences.user_id', $user->id)
            ->where('genres.is_active', true)
            ->orderByDesc('user_genre_preferences.preference_weight')
            ->orderBy('genres.name')
            ->limit(5)
            ->get(['genres.id', 'genres.name', 'genres.slug']);

        $featuredIds = $recommendations->pluck('anime_id')
            ->merge($suggestions->pluck('id'))
            ->values()->all();

        $genrePicks = collect();
        if ($preferredGenres->isNotEmpty()) {
            $genrePicks = Anime::query()->publicVisible()
                ->whereNotIn('id', $ratedIds)
                ->whereNotIn('id', $hiddenIds)
                ->whereNotIn('id', $featuredIds)
                ->whereHas('genres', fn ($q) => $q->whereIn('genres.id', $preferredGenres->pluck('id')->all()))
                ->with('genres')
                ->orderByDesc('community_rating_count')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        }

        $excludedDiscovery = array_merge($featuredIds, $genrePicks->pluck('id')->all());
        $newInCatalog = Anime::query()->publicVisible()
            ->whereNotIn('id', $ratedIds)
            ->whereNotIn('id', $hiddenIds)
            ->whereNotIn('id', $excludedDiscovery)
            ->with('genres')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $watching = DB::table('user_anime_lists')
            ->join('anime', 'anime.id', '=', 'user_anime_lists.anime_id')
            ->where('user_anime_lists.user_id', $user->id)
            ->whereIn('user_anime_lists.status', ['planned', 'watching', 'on_hold'])
            ->where('anime.is_published', true)
            ->where('anime.is_adult', false)
            ->whereIn('anime.audience_rating', ['GENERAL', 'TEEN'])
            ->whereNull('anime.deleted_at')
            ->orderByDesc('user_anime_lists.updated_at')
            ->limit(4)
            ->get(['anime.slug', 'anime.title_romaji', 'anime.cover_url', 'user_anime_lists.status']);

        // Tidak ada jumlah/antrian/model_runs/evaluasi di payload Dashboard User.
        return Inertia::render('user/dashboard', [
            'recommendations' => $recommendations,
            'suggestions' => $suggestions,
            'preferredGenres' => $preferredGenres,
            'genrePicks' => $genrePicks,
            'newInCatalog' => $newInCatalog,
            'watching' => $watching,
            'refreshPending' => app(RecommendationRefreshQueue::class)->pending((int) $user->id),
        ]);
    }
}
