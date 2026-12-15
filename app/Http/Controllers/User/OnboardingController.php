<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Genre;
use App\Models\UserRating;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * v12: Only explicit, voluntary onboarding choices are persisted.
 * A missing rating is not interpreted as 0, 8, or a watched title.
 */
final class OnboardingController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user', 403);

        if ($user->onboarding_status === 'completed') {
            return redirect()->route('user.dashboard');
        }

        $genres = Genre::query()->where('is_active', true)
            ->orderBy('name')->get(['id', 'name', 'slug']);

        // Public, nonadult anime only. No login-email, model internals or other users' ratings.
        $anime = Anime::query()->publicVisible()->with('genres:id,name,slug')
            ->orderByDesc('community_rating_count')
            ->orderByDesc('id')
            ->limit(80)
            ->get(['id', 'slug', 'title_romaji', 'title_english', 'cover_url',
                   'format', 'season_year', 'community_rating_count']);

        $selectedGenres = DB::table('user_genre_preferences')
            ->where('user_id', $user->id)->pluck('genre_id')->map(fn ($id) => (int) $id);

        // Prior ratings are for display only, never silently resubmitted.
        $ratedAnimeIds = DB::table('user_ratings')
            ->where('user_id', $user->id)->pluck('anime_id')->map(fn ($id) => (int) $id);

        return Inertia::render('user/onboarding', [
            'genres' => $genres,
            'anime' => $anime,
            'selectedGenres' => $selectedGenres,
            'ratedAnimeIds' => $ratedAnimeIds,
        ]);
    }

    public function complete(Request $request, RecommendationRefreshQueue $refresh): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user', 403);

        // Explicit genre choice is required to finish. Rating is optional.
        $data = $request->validate([
            'genre_ids' => ['required', 'array', 'min:1', 'max:5'],
            'genre_ids.*' => [
                'required', 'integer', 'distinct',
                Rule::exists('genres', 'id')->where('is_active', true),
            ],
            'ratings' => ['sometimes', 'array', 'max:10'],
            'ratings.*.anime_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('anime', 'id')
                    ->where('is_published', true)
                    ->where('is_adult', false)
                    ->whereIn('audience_rating', ['GENERAL', 'TEEN'])
                    ->whereNull('deleted_at'),
            ],
            'ratings.*.rating' => ['required', 'integer', 'between:1,10'],
        ]);

        $entries = collect($data['ratings'] ?? [])->sortBy('anime_id')->values();
        $timestamp = now();

        DB::transaction(function () use ($user, $data, $entries, $timestamp): void {
            DB::table('user_genre_preferences')->where('user_id', $user->id)->delete();
            foreach ($data['genre_ids'] as $genreId) {
                DB::table('user_genre_preferences')->insert([
                    'user_id' => $user->id,
                    'genre_id' => $genreId,
                    'preference_weight' => 1,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }

            foreach ($entries as $entry) {
                // Lock the anime row before recomputing community aggregates.
                $anime = Anime::query()->publicVisible()
                    ->whereKey((int) $entry['anime_id'])->lockForUpdate()->firstOrFail();

                UserRating::query()->updateOrCreate(
                    ['user_id' => $user->id, 'anime_id' => $anime->id],
                    ['rating' => (int) $entry['rating']]
                );

                $summary = DB::table('user_ratings')->where('anime_id', $anime->id)
                    ->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
                $total = (int) ($summary->total ?? 0);
                $anime->update([
                    'community_rating_count' => $total,
                    'community_rating' => $total ? round((float) $summary->average, 2) : null,
                ]);
            }

            $user->forceFill(['onboarding_status' => 'completed'])->save();
        });

        $queued = $refresh->dispatch((int) $user->id);
        $message = $queued
            ? 'Preferensi tersimpan. Rekomendasi Anda sedang diperbarui.'
            : 'Preferensi tersimpan. Rekomendasi dapat diperbarui kembali melalui sistem.';

        return redirect()->route('user.dashboard')->with('success', $message);
    }

    public function skip(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user', 403);

        // Skipping never writes synthetic ratings or empties preexisting preferences.
        if ($user->onboarding_status !== 'completed') {
            $user->forceFill(['onboarding_status' => 'skipped'])->save();
        }

        return redirect()->route('user.dashboard')
            ->with('success', 'Panduan dilewati. Anda bisa memilih genre dan memberikan rating kapan saja.');
    }
}
