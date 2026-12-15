<?php

declare(strict_types=1);

/** CLI fixture: php tests/test_hyperparameters_v19.php. Never opens Laravel DB. */
$root = dirname(__DIR__);
foreach ([
    'app/Services/Recommendation/Math.php',
    'app/Services/Research/RatingHoldoutSplitter.php',
    'app/Services/Research/OfflineResearchEvaluator.php',
    'app/Services/Research/SyntheticDatasetV16.php',
    'app/Services/Research/HyperparameterSweepV19.php',
] as $relative) {
    $path = $root.'/'.$relative;
    if (!is_file($path)) { fwrite(STDERR, "MISSING $relative\n"); exit(1); }
    require_once $path;
}
use App\Services\Research\HyperparameterSweepV19;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\SyntheticDatasetV16;

function assert19(bool $condition, string $name): void
{
    if (!$condition) { fwrite(STDERR, "FAIL $name\n"); exit(1); }
    echo "PASS $name\n";
}
$genres = ['action','fantasy','romance','sports','drama','adventure','comedy','horror','mystery','sci-fi'];
$catalog = []; $vectors = [];
for ($id = 1; $id <= 46; $id++) {
    $genre = $genres[$id % count($genres)];
    $other = $genres[($id * 3 + 1) % count($genres)];
    $catalog[] = ['id' => $id, 'title' => "Fixture anime $id", 'genres' => array_values(array_unique([$genre, $other]))];
    $vectors[$id] = ["genre:$genre" => 1.0, "genre:$other" => 0.7, "syn:fixture$id" => 0.3];
}
$synthetic = SyntheticDatasetV16::generate($catalog, 30, 20, 'v19_fixture2026');
$outer = RatingHoldoutSplitter::split($synthetic['rows'], 'v19_fixture2026', 0.20, 5, 3, 1);
$cfg = [
    'neighbors_k' => 20, 'min_common_ratings' => 3,
    'shrinkage_lambda' => 10, 'base_cf_weight' => 0.6,
    'minimum_ratings_for_full_cf' => 10,
    'minimum_neighbors_for_full_cf' => 5,
];
assert19(count($outer['train']) === 480 && count($outer['test']) === 120, '600 rating synthetic, 480 outer TRAIN, 120 TEST reserved');
$start = microtime(true);
$result = HyperparameterSweepV19::run($outer['train'], $vectors, $cfg, 'v19_fixture2026', 0.1, 3, 8);
assert19(count($result['stages']) === 3, 'three sequential tuning stages');
assert19(array_map('count', array_map(static fn(array $s): array => $s['results'], $result['stages'])) === [6,4,5], '6 neighbor, 4 common, 5 shrinkage choices');
assert19($result['reference_top_k'] === 10 && $result['frozen_v18_cf_weight'] === 0.1, 'NDCG@10 and v18 weight frozen');
assert19(count($result['top_k_sensitivity']) === 4, 'Top-K sensitivity 5,10,15,20');
assert19(array_column($result['top_k_sensitivity'], 'top_k') === [5,10,15,20], 'Top-K values ordered');
assert19($result['original_configuration']['base_cf_weight'] === 0.6, 'production baseline preserved');
assert19($result['selected_configuration']['base_cf_weight'] === 0.1, 'selected base weight unchanged');
assert19($result['comparison_at_10']['v19_staged_tuned']['ndcg_at_k'] !== null, 'valid ranking NDCG output');
assert19($result['selected_configuration']['neighbors_k'] >= 5, 'valid neighbor selection');
assert19(count($result['fold_stats']) === 3, 'three validation folds only within TRAIN');
assert19($result['outer_train_ratings'] === 480, 'experiment input excludes 120 outer TEST ratings');
$rerun = HyperparameterSweepV19::run($outer['train'], $vectors, $cfg, 'v19_fixture2026', 0.1, 3, 8);
assert19($rerun === $result, 'deterministic repeat with same data and seed');
try {
    HyperparameterSweepV19::run($outer['train'], [], $cfg, 'v19_fixture2026', 0.1);
    assert19(false, 'invalid vectors rejected');
} catch (InvalidArgumentException $e) {
    assert19(true, 'invalid vectors rejected');
}
try {
    HyperparameterSweepV19::run($outer['train'], $vectors, $cfg, 'v19_fixture2026', 1.1);
    assert19(false, 'invalid weight rejected');
} catch (InvalidArgumentException $e) {
    assert19(true, 'invalid weight rejected');
}
printf("PASS offline fixture, no Laravel DB. Runtime %.3f sec.\n", microtime(true) - $start);
