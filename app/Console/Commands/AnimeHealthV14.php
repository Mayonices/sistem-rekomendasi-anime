<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only check: does not trigger, clear, or recreate a recommendation job. */
final class AnimeHealthV14 extends Command
{
    protected $signature = 'anime:health-v14';
    protected $description = 'Audit konfigurasi queue rekomendasi NOCTURNE tanpa mengubah database';

    public function handle(): int
    {
        $connection = (string) config('queue.default', 'unknown');
        $cache = (string) config('cache.default', 'unknown');
        $retryAfter = (int) config('queue.connections.database.retry_after', 0);
        $this->info('NOCTURNE v14 — HEALTH CHECK (READ ONLY)');

        try {
            $hasJobs = Schema::hasTable('jobs');
            $queued = $hasJobs ? DB::table('jobs')->where('queue', 'recommendations')->count() : null;
            $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null;
            $ratings = Schema::hasTable('user_ratings') ? DB::table('user_ratings')->count() : null;

            $this->table(['Indikator', 'Nilai'], [
                ['QUEUE_CONNECTION', $connection],
                ['CACHE_STORE', $cache],
                ['database.retry_after (detik)', $retryAfter ?: 'tidak diketahui'],
                ['Jobs pada queue recommendations', $queued ?? 'tabel jobs tidak ditemukan'],
                ['Failed jobs (semua queue)', $failed ?? 'tabel failed_jobs tidak ditemukan'],
                ['Rating User tersimpan', $ratings ?? 'tabel user_ratings tidak ditemukan'],
            ]);

            if ($connection === 'sync') {
                $this->warn('Queue sync tidak didukung oleh RecommendationRefreshQueue. Gunakan QUEUE_CONNECTION=database.');
            } elseif ($connection !== 'database') {
                $this->warn('Queue bukan database; jumlah job pada tabel jobs mungkin tidak mewakili queue aktif.');
            }
            if ($retryAfter > 0 && $retryAfter <= 950 && $connection === 'database') {
                $this->warn('retry_after <= 950. Jika worker memakai --timeout=950, naikkan retry_after lebih besar dari timeout.');
            }
            if ($queued !== null && $queued > 0) {
                $this->line('Ada job menunggu pada queue recommendations. Pastikan worker dijalankan dengan --queue=recommendations,default.');
            }
            if ($failed !== null && $failed > 0) {
                $this->warn('Ada failed jobs. Periksa php artisan queue:failed sebelum melakukan retry yang tepat.');
            }
            $this->comment('Catatan: tabel queue tidak dapat memastikan apakah sebuah worker sedang berjalan.');
            $this->comment('Rating langsung tersimpan; hasil personal baru muncul setelah job selesai dan halaman memuat data terbaru.');
            $this->comment('Perubahan rating satu User tidak otomatis rebuild seluruh User lain.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Health check gagal: '.$e->getMessage());
            return self::FAILURE;
        }
    }
}
