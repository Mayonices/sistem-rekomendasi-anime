<?php

namespace App\Services\Recommendation;

use App\Jobs\RefreshUserRecommendations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Satu titik dispatch untuk semua perubahan profil User.
 * Hanya menyimpan ID; objek User yang mungkin kedaluwarsa tidak diserialisasi.
 */
final class RecommendationRefreshQueue
{
    public static function pendingKey(int $userId): string
    {
        return 'nocturne:recommendation-pending:'.$userId;
    }

    public function pending(int $userId): bool
    {
        try {
            return (bool) Cache::get(self::pendingKey($userId), false);
        } catch (\Throwable $exception) {
            Log::warning('Status antrean rekomendasi tidak dapat dibaca', [
                'user_id' => $userId, 'message' => $exception->getMessage(),
            ]);
            return false;
        }
    }

    public function dispatch(int $userId): bool
    {
        $token = (string) Str::uuid();
        try {
            if (config('queue.default') === 'sync') {
                Log::warning('QUEUE_CONNECTION=sync: pekerjaan rekomendasi tidak dijalankan dari permintaan web', [
                    'user_id' => $userId,
                ]);
                return false;
            }
            // Token memastikan job lama tidak menghapus status job yang lebih baru.
            Cache::put(self::pendingKey($userId), $token, now()->addMinutes(15));
            RefreshUserRecommendations::dispatch($userId, $token)
                ->onQueue('recommendations')
                ->afterCommit();
            return true;
        } catch (\Throwable $exception) {
            try {
                if (Cache::get(self::pendingKey($userId)) === $token) {
                    Cache::forget(self::pendingKey($userId));
                }
            } catch (\Throwable $ignored) {}
            Log::error('Gagal menjadwalkan refresh rekomendasi', [
                'user_id' => $userId, 'message' => $exception->getMessage(),
            ]);
            return false;
        }
    }
}
