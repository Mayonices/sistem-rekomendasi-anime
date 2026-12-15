<?php
namespace App\Console\Commands;
use App\Services\Recommendation\HybridRecommender;
use Illuminate\Console\Command;
class RebuildAnimeRecommendations extends Command {
    protected $signature='anime:rebuild';
    protected $description='Hitung TF-IDF, similarity, dan rekomendasi Hybrid untuk semua user';
    public function handle(HybridRecommender $engine): int {
        $run=$engine->rebuildAll(); $this->info("Selesai. Model run #{$run}."); return self::SUCCESS;
    }
}
