<?php
namespace App\Jobs;
use App\Services\Recommendation\HybridRecommender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class RebuildRecommendations implements ShouldQueue {
    use Queueable;
    public int $timeout = 900;
    public int $tries = 1;
    public function __construct(public ?int $initiatorId=null) {}
    public function handle(HybridRecommender $engine): void { $engine->rebuildAll($this->initiatorId); }
}
