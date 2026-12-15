<?php

namespace App\Console\Commands;

use App\Jobs\RebuildRecommendations;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnimeQueueRebuild extends Command
{
    protected $signature = 'anime:queue-rebuild {--force : Abaikan jeda pengiriman ulang}';
    protected $description = 'Jadwalkan rebuild seluruh rekomendasi melalui Laravel Queue';

    public function handle(): int
    {
        if (config('queue.default') === 'sync') {
            $this->error('QUEUE_CONNECTION=sync: rebuild akan berjalan di foreground. Aktifkan koneksi database terlebih dahulu.');
            return self::FAILURE;
        }

        if (DB::table('model_runs')->where('run_type', 'generate_recommendations')->where('status', 'running')->exists()) {
            $this->warn('Terdapat run rebuild yang berstatus running.');
            return self::SUCCESS;
        }
        $key = 'nocturne:rebuild-enqueued';
        if (!$this->option('force') && !Cache::add($key, true, now()->addHours(4))) {
            $this->warn('Rebuild telah dijadwalkan dalam 4 jam terakhir. Gunakan --force jika memang perlu.');
            return self::SUCCESS;
        }

        try {
            RebuildRecommendations::dispatch()->onQueue('recommendations');
        } catch (\Throwable $exception) {
            Cache::forget($key);
            $this->error('Gagal enqueue: '.$exception->getMessage());
            return self::FAILURE;
        }
        $this->info('Rebuild telah masuk antrean recommendations. Pastikan queue worker aktif.');
        return self::SUCCESS;
    }
}
