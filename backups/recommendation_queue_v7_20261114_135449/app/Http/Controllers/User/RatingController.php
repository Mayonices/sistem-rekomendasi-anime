<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\UserRating;
use App\Services\Recommendation\HybridRecommender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RatingController extends Controller
{
    public function store(Request $request, Anime $anime, HybridRecommender $engine): RedirectResponse
    {
        $this->validateAccess($request, $anime);
        $validated = $request->validate(['rating' => 'required|integer|between:1,10']);

        // Kunci baris anime agar agregasi tidak tertimpa oleh rating yang masuk bersamaan.
        DB::transaction(function () use ($request, $anime, $validated) {
            Anime::whereKey($anime->getKey())->lockForUpdate()->firstOrFail();
            UserRating::updateOrCreate(
                ['user_id' => $request->user()->id, 'anime_id' => $anime->id],
                ['rating' => $validated['rating']]
            );
            $this->refreshRating($anime);
        });

        // Tidak membatalkan rating yang sudah tersimpan jika refresh personalisasi gagal.
        $updated = $this->updatePersonalRecommendations($request, $engine);
        return back()->with('success', $updated
            ? 'Rating disimpan dan rekomendasi pribadi diperbarui.'
            : 'Rating disimpan. Rekomendasi akan diperbarui pada proses berikutnya.');
    }

    public function destroy(Request $request, Anime $anime, HybridRecommender $engine): RedirectResponse
    {
        $this->validateAccess($request, $anime);
        DB::transaction(function () use ($request, $anime) {
            Anime::whereKey($anime->getKey())->lockForUpdate()->firstOrFail();
            UserRating::where('user_id', $request->user()->id)
                ->where('anime_id', $anime->id)
                ->delete();
            $this->refreshRating($anime);
        });

        $updated = $this->updatePersonalRecommendations($request, $engine);
        return back()->with('success', $updated
            ? 'Rating dihapus dan rekomendasi pribadi diperbarui.'
            : 'Rating dihapus. Rekomendasi akan diperbarui pada proses berikutnya.');
    }

    private function validateAccess(Request $request, Anime $anime): void
    {
        abort_unless($request->user()?->role === 'user', 403);
        abort_unless(
            $anime->is_published && !$anime->is_adult && in_array($anime->audience_rating, ['GENERAL', 'TEEN'], true),
            404
        );
    }

    private function refreshRating(Anime $anime): void
    {
        $aggregate = DB::table('user_ratings')
            ->where('anime_id', $anime->id)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();
        $count = (int) ($aggregate->total ?? 0);
        $anime->update([
            'community_rating_count' => $count,
            'community_rating' => $count > 0 ? round((float) $aggregate->average, 2) : null,
        ]);
    }

    private function updatePersonalRecommendations(Request $request, HybridRecommender $engine): bool
    {
        try {
            $engine->generateForUser($request->user());
            return true;
        } catch (\Throwable $exception) {
            Log::warning('Refresh rekomendasi setelah rating gagal', [
                'user_id' => $request->user()->id,
                'exception' => $exception,
            ]);
            return false;
        }
    }
}
