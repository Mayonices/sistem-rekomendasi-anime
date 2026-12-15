<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Recommendation\HybridRecommender;
use App\Services\Recommendation\RecommendationRefreshQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Memproses perhitungan PERSONAL di luar HTTP request.
 * Job membaca data User TERBARU setelah transaksi rating/preferensi selesai.
 */
class RefreshUserRecommendations implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 240;

    public function __construct(public int $userId, public string $token) {}

    public function middleware(): array
    {
        // Menghindari dua proses menulis daftar rekomendasi user yang sama secara bersamaan.
        return [(new WithoutOverlapping('nocturne:refresh-user:'.$this->userId))
            ->releaseAfter(15)->expireAfter(300)];
    }

    public function backoff(): array
    {
        return [15, 30, 60, 120];
    }

    public function handle(HybridRecommender $engine): void
    {
        $user = User::query()->find($this->userId);
        if (!$user || !$user->is_active || $user->role !== 'user') {
            $this->clearPendingIfCurrent();
            return;
        }

        $engine->generateForUser($user);
        $this->clearPendingIfCurrent();
    }

    public function failed(?\Throwable $exception): void
    {
        $this->clearPendingIfCurrent();
        Log::error('Job refresh rekomendasi gagal setelah semua percobaan', [
            'user_id' => $this->userId,
            'message' => $exception?->getMessage(),
        ]);
    }

    private function clearPendingIfCurrent(): void
    {
        $key = RecommendationRefreshQueue::pendingKey($this->userId);
        if (Cache::get($key) === $this->token) Cache::forget($key);
    }
}
