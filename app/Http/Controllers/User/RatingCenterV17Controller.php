<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\UserRating;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class RatingCenterV17Controller extends Controller
{
    public function index(Request $request, RecommendationRefreshQueue $refresh): Response
    {
        abort_unless($request->user()?->role === 'user' && $request->user()->is_active, 403);
        $userId = (int) $request->user()->id;
        $ratings = UserRating::where('user_id', $userId)->pluck('rating', 'anime_id');
        // Only public catalog metadata and the current user's own ratings leave the server.
        $items = Anime::publicVisible()->with('genres:id,name,slug')
            ->orderBy('title_romaji')->orderBy('id')
            ->get(['id','slug','title_romaji','title_english','cover_url'])
            ->map(fn (Anime $anime) => [
                'id' => (int) $anime->id,
                'slug' => $anime->slug,
                'title' => $anime->title_romaji,
                'englishTitle' => $anime->title_english,
                'cover' => $anime->cover_url,
                'genres' => $anime->genres->map(fn ($genre) => ['slug' => $genre->slug, 'name' => $genre->name])->values(),
                'rating' => $ratings->has($anime->id) ? (int) $ratings->get($anime->id) : null,
            ])->values();

        return Inertia::render('user/rating-center-v17', [
            'items' => $items,
            'ratingResult' => $request->session()->get('rating_center_v17_result'),
            'recommendationPending' => $refresh->pending($userId),
            'batchLimit' => 100,
        ]);
    }

    public function store(Request $request, RecommendationRefreshQueue $refresh): RedirectResponse
    {
        abort_unless($request->user()?->role === 'user' && $request->user()->is_active, 403);
        $userId = (int) $request->user()->id;
        $data = $request->validate([
            'ratings' => ['required','array','min:1','max:100'],
            'ratings.*' => ['required','array:anime_id,rating'],
            'ratings.*.anime_id' => ['required','integer','min:1','distinct'],
            'ratings.*.rating' => ['required','integer','between:1,10'],
        ]);
        $rows = collect($data['ratings'])->sortBy(fn ($row) => (int) $row['anime_id'])->values();
        // Same anime-row lock and aggregation as v7 single-rating writes.
        // Sorted locks, all-or-nothing transaction, and one refresh after commit.
        $changed = DB::transaction(function () use ($rows, $userId) {
            $lockedAnime = [];
            foreach ($rows as $row) {
                $id = (int) $row['anime_id'];
                $anime = Anime::publicVisible()->whereKey($id)->lockForUpdate()->first();
                if (!$anime) {
                    throw ValidationException::withMessages(['ratings' => 'Ada anime yang tidak lagi tersedia. Muat ulang katalog sebelum menyimpan.']);
                }
                $lockedAnime[$id] = $anime;
            }
            // Acquire all locks before any non-locking read (MySQL snapshot consistency).
            $changed = 0;
            foreach ($rows as $row) {
                $id = (int) $row['anime_id'];
                $anime = $lockedAnime[$id];
                $rating = (int) $row['rating'];
                $existing = UserRating::where('user_id', $userId)->where('anime_id', $id)->first();
                if ($existing && (int) $existing->rating === $rating) {
                    continue;
                }
                UserRating::updateOrCreate(['user_id' => $userId, 'anime_id' => $id], ['rating' => $rating]);
                $aggregate = DB::table('user_ratings')->where('anime_id', $id)
                    ->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
                $count = (int) $aggregate->total;
                $anime->update([
                    'community_rating_count' => $count,
                    'community_rating' => $count > 0 ? round((float) $aggregate->average, 2) : null,
                ]);
                $changed++;
            }
            return $changed;
        }, 3);
        $queued = $changed > 0 ? $refresh->dispatch($userId) : null;
        return redirect()->route('user.rating-center-v17.index')->with('rating_center_v17_result', [
            'changed' => $changed,
            'queued' => $queued,
        ]);
    }
}
