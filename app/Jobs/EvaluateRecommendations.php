<?php
namespace App\Jobs;
use App\Services\Recommendation\EvaluationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class EvaluateRecommendations implements ShouldQueue {
    use Queueable;
    public int $timeout=900;
    public int $tries=1;
    public function __construct(public ?int $initiatorId=null) {}
    public function handle(EvaluationService $service): void {$service->run($this->initiatorId);}
}
