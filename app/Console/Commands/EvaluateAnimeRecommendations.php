<?php
namespace App\Console\Commands;
use App\Services\Recommendation\EvaluationService;
use Illuminate\Console\Command;
class EvaluateAnimeRecommendations extends Command {
    protected $signature='anime:evaluate';
    protected $description='Evaluasi offline UBCF, CBF, Hybrid dan Popularity dengan holdout';
    public function handle(EvaluationService $service): int {$id=$service->run();$this->info("Evaluasi selesai. Model run #{$id}");return self::SUCCESS;}
}
