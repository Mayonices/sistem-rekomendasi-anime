<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\UserRating;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    public function store(Request $request, Anime $anime, RecommendationRefreshQueue $refresh): RedirectResponse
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
        $queued = $refresh->dispatch((int) $request->user()->id);
        return back()->with('success', $queued
            ? 'Rating disimpan. Rekomendasi sedang dijadwalkan melalui antrean.'
            : 'Rating disimpan, tetapi refresh otomatis belum dapat dijadwalkan. Hubungi Admin.');
    }

    public function destroy(Request $request, Anime $anime, RecommendationRefreshQueue $refresh): RedirectResponse
    {
        $this->validateAccess($request, $anime);
        DB::transaction(function () use ($request, $anime) {
            Anime::whereKey($anime->getKey())->lockForUpdate()->firstOrFail();
            UserRating::where('user_id', $request->user()->id)
                ->where('anime_id', $anime->id)
                ->delete();
            $this->refreshRating($anime);
        });

        $queued = $refresh->dispatch((int) $request->user()->id);
        return back()->with('success', $queued
            ? 'Rating dihapus. Rekomendasi sedang dijadwalkan melalui antrean.'
            : 'Rating dihapus, tetapi refresh otomatis belum dapat dijadwalkan. Hubungi Admin.');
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
}
