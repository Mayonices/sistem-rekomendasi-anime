<?php

declare(strict_types=1);

/** Standalone fixture: php tests/test_hybrid_weights_v18.php (no DB writes). */
$project = dirname(__DIR__);
foreach ([
    'app/Services/Recommendation/Math.php',
    'app/Services/Research/RatingHoldoutSplitter.php',
    'app/Services/Research/OfflineResearchEvaluator.php',
    'app/Services/Research/SyntheticDatasetV16.php',
    'app/Services/Research/HybridWeightSweepV18.php',
] as $rel) {
    $path = $project.'/'.$rel;
    if (!is_file($path)) { fwrite(STDERR,"MISSING $rel\n"); exit(1); }
    require_once $path;
}
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\SyntheticDatasetV16;
use App\Services\Research\HybridWeightSweepV18;

function check(bool $ok, string $label): void {
    if (!$ok) { fwrite(STDERR,"FAIL $label\n");exit(1); }
    echo "PASS $label\n";
}

$genres = ['action','fantasy','romance','sports','drama','adventure','comedy','horror','mystery','sci-fi'];
$catalog=[]; $vectors=[];
for ($id=1;$id<=46;$id++) {
    $g = $genres[$id % count($genres)];
    $g2 = $genres[($id*3+1)%count($genres)];
    $catalog[] = ['id'=>$id,'title'=>'Fixture anime '.$id,'genres'=>array_values(array_unique([$g,$g2]))];
    $vectors[$id] = ['genre:'.$g=>1.0,'genre:'.$g2=>0.7,'syn:fixture'.$id=>0.3];
}
$data = SyntheticDatasetV16::generate($catalog,30,20,'v18_test2026');
$outer = RatingHoldoutSplitter::split($data['rows'],'v18_test2026',.20,5,3,1);
$config = [
    'neighbors_k'=>20,'min_common_ratings'=>3,'shrinkage_lambda'=>10,
    'base_cf_weight'=>0.6,'minimum_ratings_for_full_cf'=>10,'minimum_neighbors_for_full_cf'=>5,
];
$start = microtime(true);
$one = HybridWeightSweepV18::run($outer['train'],$vectors,$config,'v18_test2026',10,8,3);
check(count($data['rows'])===600,'v16 creates 600 synthetic ratings');
check(count($outer['train'])===480 && count($outer['test'])===120,'outer 80:20 TEST reserved');
check(count($one['results'])===11 && count($one['fold_stats'])===3,'11 weights, 3 inner validation folds');
check($one['selected']['ndcg_at_k'] !== null && $one['selected']['evaluated_user_folds'] > 0,'winner selected using validation NDCG');
check($one['baseline']['base_cf_weight'] === 0.6,'original baseline 60:40 present');
check($one['selected']['ndcg_at_k'] >= $one['baseline']['ndcg_at_k'],'selected validation NDCG at least baseline');
check(array_sum(array_map(static fn($f)=>$f['validation_ratings'],$one['fold_stats'])) > 0,'inner validation data exists');
check(count($outer['train'])+count($outer['test'])===600,'no rating pair leaked or removed');
$two = HybridWeightSweepV18::run($outer['train'],$vectors,$config,'v18_test2026',10,8,3);
check($one === $two,'identical seed & dataset reproducible');
$failed = false;
try { HybridWeightSweepV18::run($outer['train'],[], $config,'v18_test2026'); }
catch (InvalidArgumentException $e) { $failed = true; }
check($failed,'missing feature vectors rejected');
printf("PASS offline research only, elapsed %.3fs (fixture)\n", microtime(true)-$start);
