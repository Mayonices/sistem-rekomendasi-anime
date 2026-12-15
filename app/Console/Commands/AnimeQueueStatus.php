<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AnimeQueueStatus extends Command
{
    protected $signature = 'anime:queue-status';
    protected $description = 'Tampilkan status antrean pembaruan rekomendasi NOCTURNE';

    public function handle(): int
    {
        $connection = config('queue.default');
        $this->info('Queue connection: '.($connection ?: 'tidak terkonfigurasi'));
        if ($connection === 'sync') {
            $this->warn('Koneksi sync tidak menjalankan pekerjaan di background. Gunakan QUEUE_CONNECTION=database untuk asinkron.');
        }

        if (Schema::hasTable('jobs')) {
            $rows = DB::table('jobs')->select('queue')->selectRaw('COUNT(*) as jumlah')
                ->groupBy('queue')->orderBy('queue')->get();
            $this->table(['Queue', 'Menunggu'], $rows->map(fn ($r) => [$r->queue, $r->jumlah])->all());
        } else {
            $this->warn('Tabel jobs tidak ditemukan. Periksa migration queue dari starter kit Laravel.');
        }
        if (Schema::hasTable('failed_jobs')) {
            $this->line('Failed jobs: '.DB::table('failed_jobs')->count());
        }
        if (Schema::hasTable('model_runs')) {
            $this->table(['Run ID', 'Tipe', 'Status'], DB::table('model_runs')
                ->orderByDesc('id')->limit(5)->get(['id','run_type','status'])
                ->map(fn ($r) => [$r->id, $r->run_type, $r->status])->all());
        }
        return self::SUCCESS;
    }
}
