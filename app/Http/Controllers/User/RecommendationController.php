<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Recommendation;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class RecommendationController extends Controller
{
    public function index(Request $request, RecommendationRefreshQueue $refresh): Response
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'user', 403);

        // Jangan memanggil generateForUser langsung saat GET: komputasi pindah ke worker.
        $rows = Recommendation::query()
            ->where('user_id', $user->id)
            ->whereHas('anime', fn ($q) => $q->publicVisible())
            ->whereNotIn('anime_id', DB::table('user_anime_feedback')
                ->where('user_id', $user->id)->select('anime_id'))
            ->whereNotIn('anime_id', DB::table('user_ratings')
                ->where('user_id', $user->id)->select('anime_id'))
            ->with(['anime.genres'])
            ->orderBy('rank_position')->limit(20)->get();

        $refreshPending = $refresh->pending((int) $user->id);
        $queuedNow = false;
        if ($rows->isEmpty() && !$refreshPending) {
            // Jika semua anime sudah dinilai/di-hide, jangan antrekan pekerjaan sia-sia.
            $hasCandidate = Anime::publicVisible()
                ->whereNotIn('id', DB::table('user_ratings')->where('user_id', $user->id)->select('anime_id'))
                ->whereNotIn('id', DB::table('user_anime_feedback')->where('user_id', $user->id)->select('anime_id'))
                ->exists();

            if ($hasCandidate) {
                try {
                    // Batasi request berulang/refreshed tabs menjadi satu dispatch / 2 menit.
                    $key = 'nocturne:bootstrap-refresh:'.$user->id;
                    if (Cache::add($key, true, now()->addMinutes(2))) {
                        $queuedNow = $refresh->dispatch((int) $user->id);
                        if (!$queuedNow) Cache::forget($key);
                    }
                } catch (\Throwable $exception) {
                    Log::warning('Tidak dapat menjadwalkan rekomendasi awal', [
                        'user_id' => $user->id, 'message' => $exception->getMessage(),
                    ]);
                }
            }
        }

        return Inertia::render('me/recommendations', [
            'recommendations' => $rows,
            'ratingCount' => $user->ratings()->count(),
            'genreCount' => $user->genres()->count(),
            'refreshPending' => $refreshPending || $queuedNow,
        ]);
    }
}
