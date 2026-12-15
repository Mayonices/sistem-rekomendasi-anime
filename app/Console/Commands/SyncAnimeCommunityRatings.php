<?php

namespace App\Console\Commands;

use App\Models\Anime;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncAnimeCommunityRatings extends Command
{
    protected $signature = 'anime:sync-community-ratings {--dry-run : Periksa saja tanpa memperbarui database}';

    protected $description = 'Sinkronkan rata-rata dan jumlah rating komunitas dari tabel user_ratings (termasuk anime diarsipkan).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $checked = 0;
        $changed = 0;

        Anime::withTrashed()->chunkById(100, function ($chunk) use ($dryRun, &$checked, &$changed) {
            $ids = $chunk->modelKeys();
            $aggregate = DB::table('user_ratings')
                ->whereIn('anime_id', $ids)
                ->selectRaw('anime_id, COUNT(*) AS rating_count, AVG(rating) AS rating_average')
                ->groupBy('anime_id')
                ->get()
                ->keyBy('anime_id');

            foreach ($chunk as $anime) {
                $checked++;
                $row = $aggregate->get($anime->id);
                $count = (int) ($row->rating_count ?? 0);
                $average = $count > 0 ? round((float) $row->rating_average, 2) : null;
                $oldCount = (int) ($anime->community_rating_count ?? 0);
                $oldAverage = $anime->community_rating === null ? null : round((float) $anime->community_rating, 2);

                if ($oldCount === $count && $oldAverage === $average) continue;
                $changed++;
                if (!$dryRun) {
                    // Menghindari update pada anime yang diarsipkan dengan Eloquent SoftDeletes scope.
                    DB::table('anime')->where('id', $anime->id)->update([
                        'community_rating_count' => $count,
                        'community_rating' => $average,
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        $this->info(($dryRun ? 'Pemeriksaan' : 'Sinkronisasi').' selesai. Anime diperiksa: '.$checked.'. Perlu disesuaikan: '.$changed.'.');
        $this->line('Kolom external_score tidak diubah.');
        return self::SUCCESS;
    }
}
