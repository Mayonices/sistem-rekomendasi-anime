<?php

declare(strict_types=1);

/**
 * Standalone, read-only regression test. No Laravel bootstrap / database.
 * Can test with sanitized fixtures included below, or with optional report
 * exports passed as three CLI args: v16.json v18.json v19.json.
 */
require_once __DIR__.'/../app/Services/Research/ResearchResultsV20.php';

use App\Services\Research\ResearchResultsV20;

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL {$label}\n");
        exit(1);
    }
    echo "PASS {$label}\n";
}

if (count($argv) === 4) {
    $reports = [];
    foreach (array_slice($argv, 1) as $file) {
        if (!is_file($file)) throw new RuntimeException("File not found: {$file}");
        $reports[] = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    }
    [$v16, $v18, $v19] = $reports;
} else {
    $metric = static fn(float $ndcg) => [
        'precision_at_k' => 0.1, 'recall_at_k' => 0.6,
        'ndcg_at_k' => $ndcg, 'coverage_at_k' => 0.8,
    ];
    $v16 = [
        'type' => 'SYNTHETIC_ONLY', 'schema_version' => 1, 'fingerprint' => 'fixture-a',
        'seed' => 'fixture', 'summary' => ['users' => 30, 'anime' => 46, 'ratings' => 600, 'density' => 0.4347826, 'covered_items' => 46],
        'split' => ['train_ratings' => 480, 'test_ratings' => 120],
        'evaluation' => ['method_metrics' => [
            'ubcf' => $metric(0.1771), 'cbf' => $metric(0.5066),
            'hybrid' => $metric(0.3540), 'popularity' => $metric(0.2056),
        ]],
    ];
    $v18 = [
        'type' => 'SYNTHETIC_VALIDATION_ONLY', 'schema_version' => 1,
        'source_fingerprint' => 'fixture-a', 'sweep' => [
            'fold_count' => 3,
            'results' => [array_merge(['base_cf_weight' => .1, 'cbf_base_weight' => .9], $metric(.363053))],
            'selected' => array_merge(['base_cf_weight' => .1], $metric(.363053)),
            'baseline' => array_merge(['base_cf_weight' => .6], $metric(.298720)),
        ],
    ];
    $v19 = [
        'type' => 'SYNTHETIC_HYPERPARAM_VALIDATION_ONLY', 'schema_version' => 1,
        'source_fingerprint' => 'fixture-a', 'frozen_v18_cf_weight' => .1,
        'experiment' => [
            'selected_configuration' => ['base_cf_weight' => .1, 'neighbors_k' => 5, 'min_common_ratings' => 3, 'shrinkage_lambda' => 0],
            'comparison_at_10' => [
                'original_60_40_or_snapshot' => $metric(.298720),
                'v18_weight_only' => $metric(.363053),
                'v19_staged_tuned' => $metric(.368626),
            ],
            'top_k_sensitivity' => [['top_k' => 10, 'original' => $metric(.298720), 'v18_weight_only' => $metric(.363053), 'tuned' => $metric(.368626)]],
        ],
    ];
}

$summary = ResearchResultsV20::compile($v16, $v18, $v19);
check($summary['availability'] === ['v16'=>'ready','v18'=>'ready','v19'=>'ready'], 'all compatible snapshots accepted');
check(!array_key_exists('rows', $summary), 'raw synthetic rating rows not exported');
check(!array_key_exists('catalog', $summary), 'full anime catalog not exported');
check(($summary['dataset']['ratings'] ?? null) === 600, '600-rating dataset summary');
check(($summary['holdout']['methods']['cbf']['ndcg_at_k'] ?? null) > ($summary['holdout']['methods']['hybrid']['ndcg_at_k'] ?? null), 'v16 method ordering read correctly');
$comparison = $summary['validation_comparison']['rows'];
check(count($comparison) === 3, 'v18+v19 comparison has three separate variants');
check(abs($comparison[2]['ndcg_at_k'] - 0.368626) < .00001, 'v19 validation NDCG 0.368626');
check(($summary['hyperparameter_experiment']['selected']['neighbors_k'] ?? null) === 5, 'selected neighbor count read');
$csv = ResearchResultsV20::csvRows($summary);
check(count($csv) > 30 && $csv[0][0] === 'dataset_type', 'csv results with headers generated');
check(!str_contains(json_encode($summary, JSON_THROW_ON_ERROR), 'SIM-001'), 'no synthetic profile identifiers in summary');

$stale18 = $v18;
$stale18['source_fingerprint'] = 'old-source';
$stale = ResearchResultsV20::compile($v16, $stale18, $v19);
check($stale['availability']['v18'] === 'outdated' && $stale['availability']['v19'] === 'outdated', 'mismatched v18 disables dependent v19 results');
check($stale['validation_comparison'] === null, 'old validation results not mixed with v16');

$wrongWeight = $v19;
$wrongWeight['frozen_v18_cf_weight'] = .6;
$wrong = ResearchResultsV20::compile($v16, $v18, $wrongWeight);
check($wrong['availability']['v19'] === 'outdated' && $wrong['weight_experiment'] !== null, 'frozen weight mismatch isolated');

$none = ResearchResultsV20::compile(null, null, null);
check($none['dataset'] === null && $none['availability']['v16'] === 'missing', 'empty state supported');

$changed16 = $v16;
$changed16['fingerprint'] = 'different-simulation';
$changed = ResearchResultsV20::compile($changed16, $v18, $v19);
check($changed['availability']['v18'] === 'outdated' && $changed['availability']['v19'] === 'outdated', 'different synthetic experiment fingerprint rejected');
echo "REPORT TESTS COMPLETE - no DB access.\n";
