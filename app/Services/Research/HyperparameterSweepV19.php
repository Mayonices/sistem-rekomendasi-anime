<?php

declare(strict_types=1);

namespace App\Services\Research;

use InvalidArgumentException;

/**
 * NOCTURNE v19: staged OFFLINE hyperparameter validation.
 * Receives only the v16 OUTER TRAIN; the v16 OUTER TEST is never passed here.
 * Compares configs on identical deterministic inner holdout folds.
 * No DB, queue, live recommendations, or global RNG state.
 *
 * Not an exhaustive grid search: each stage fixes parameters picked previously.
 * A large advantage on this synthetic dataset does not establish generalization.
 */
final class HyperparameterSweepV19
{
    private const NEIGHBOR_CHOICES = [5, 10, 15, 20, 25, 30];
    private const COMMON_CHOICES = [2, 3, 4, 5];
    private const SHRINKAGE_CHOICES = [0, 5, 10, 20, 30];
    private const TOP_CHOICES = [5, 10, 15, 20];

    public static function run(
        array $outerTrain,
        array $vectors,
        array $originalConfig,
        string $seed,
        float $v18CfWeight,
        int $folds = 3,
        int $threshold = 8
    ): array {
        if (count($outerTrain) < 100 || !$vectors || $folds < 1 || $folds > 3 ||
            $threshold < 1 || $threshold > 10 || !is_finite($v18CfWeight) ||
            $v18CfWeight < 0 || $v18CfWeight > 1 ||
            !preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $seed)) {
            throw new InvalidArgumentException('Konfigurasi eksperimen v19 tidak valid atau data TRAIN terlalu kecil.');
        }

        $config = array_merge([
            'neighbors_k' => 20, 'min_common_ratings' => 3,
            'shrinkage_lambda' => 10, 'base_cf_weight' => 0.6,
            'minimum_ratings_for_full_cf' => 10,
            'minimum_neighbors_for_full_cf' => 5,
        ], $originalConfig);
        $original = [
            'neighbors_k' => (int)$config['neighbors_k'],
            'min_common_ratings' => (int)$config['min_common_ratings'],
            'shrinkage_lambda' => (float)$config['shrinkage_lambda'],
            'base_cf_weight' => (float)$config['base_cf_weight'],
        ];
        $foldData = [];
        $foldStats = [];
        for ($fold = 1; $fold <= $folds; $fold++) {
            // Preserve the EXACT v18 fold seeds to make comparisons transparent.
            $split = RatingHoldoutSplitter::split($outerTrain, 'v18-inner-'.$fold.'-'.$seed, .25, 5, 3, 1);
            if (!$split['test']) {
                throw new InvalidArgumentException('Data TRAIN belum cukup untuk validasi parameter.');
            }
            $foldData[] = ['train' => $split['train'], 'valid' => $split['test']];
            $foldStats[] = [
                'fold' => $fold,
                'train_ratings' => count($split['train']),
                'validation_ratings' => count($split['test']),
                'validation_users' => count(array_unique(array_column($split['test'], 'user_id'))),
            ];
        }
        $cache = [];
        $evaluate = static function (array $changes, int $topK = 10) use ($config, $foldData, $vectors, $threshold, &$cache): array {
            $cfg = array_merge($config, $changes);
            $cacheKey = hash('sha256', json_encode([$cfg, $topK], JSON_THROW_ON_ERROR));
            if (isset($cache[$cacheKey])) return $cache[$cacheKey];
            $perFold = [];
            foreach ($foldData as $split) {
                $evaluated = OfflineResearchEvaluator::evaluate(
                    $split['train'], $split['valid'], $vectors, $cfg, $topK, $threshold
                );
                $perFold[] = [
                    'hybrid' => $evaluated['method_metrics']['hybrid'],
                    'ubcf' => $evaluated['method_metrics']['ubcf'],
                ];
            }
            return $cache[$cacheKey] = self::aggregate($perFold);
        };

        // IMPORTANT: freeze v18's selected base weight; do not retune it on v19's validation.
        // One-factor-at-a-time avoids the 6*4*5*4*2 full grid during an HTTP request.
        $fixed = [
            'base_cf_weight' => $v18CfWeight,
            'neighbors_k' => $original['neighbors_k'],
            'min_common_ratings' => $original['min_common_ratings'],
            'shrinkage_lambda' => $original['shrinkage_lambda'],
        ];
        $stages = [];
        foreach ([
            ['key' => 'neighbors_k', 'name' => 'Jumlah tetangga UBCF', 'choices' => self::NEIGHBOR_CHOICES],
            ['key' => 'min_common_ratings', 'name' => 'Minimum rating bersama', 'choices' => self::COMMON_CHOICES],
            ['key' => 'shrinkage_lambda', 'name' => 'Shrinkage lambda', 'choices' => self::SHRINKAGE_CHOICES],
        ] as $stage) {
            $entries = [];
            foreach ($stage['choices'] as $choice) {
                $stats = $evaluate(array_merge($fixed, [$stage['key'] => $choice]));
                $entries[] = ['value' => $choice] + $stats;
            }
            $ranked = array_values(array_filter($entries, static fn(array $row): bool => $row['ndcg_at_k'] !== null));
            if (!$ranked) throw new InvalidArgumentException('Tidak ada User validasi dengan rating relevan untuk perbandingan.');
            $oldValue = (float)$fixed[$stage['key']];
            usort($ranked, static function (array $a, array $b) use ($oldValue): int {
                // Reproduce v18 selection order: NDCG, precision, recall;
                // for exact ties prefer least deviation from the original parameter.
                return ($b['ndcg_at_k'] <=> $a['ndcg_at_k'])
                    ?: ($b['precision_at_k'] <=> $a['precision_at_k'])
                    ?: ($b['recall_at_k'] <=> $a['recall_at_k'])
                    ?: (abs($a['value'] - $oldValue) <=> abs($b['value'] - $oldValue))
                    ?: ($a['value'] <=> $b['value']);
            });
            $winner = $ranked[0];
            $fixed[$stage['key']] = $winner['value'];
            $stages[] = [
                'parameter' => $stage['key'],
                'label' => $stage['name'],
                'previous_value' => $oldValue,
                'selected_value' => $winner['value'],
                'selected' => $winner,
                'results' => $entries,
            ];
        }
        $tuned = $evaluate($fixed);
        $originalAt10 = $evaluate($original);
        $v18Only = $evaluate([
            'base_cf_weight' => $v18CfWeight,
            'neighbors_k' => $original['neighbors_k'],
            'min_common_ratings' => $original['min_common_ratings'],
            'shrinkage_lambda' => $original['shrinkage_lambda'],
        ]);
        $sensitivity = [];
        foreach (self::TOP_CHOICES as $k) {
            $sensitivity[] = [
                'top_k' => $k,
                'original' => $evaluate($original, $k),
                'v18_weight_only' => $evaluate([
                    'base_cf_weight' => $v18CfWeight,
                    'neighbors_k' => $original['neighbors_k'],
                    'min_common_ratings' => $original['min_common_ratings'],
                    'shrinkage_lambda' => $original['shrinkage_lambda'],
                ], $k),
                'tuned' => $evaluate($fixed, $k),
            ];
        }
        return [
            'selection_metric' => 'validation_ndcg_at_10',
            'reference_top_k' => 10,
            'relevance_threshold' => $threshold,
            'inner_split_ratio' => 0.25,
            'fold_count' => $folds,
            'fold_stats' => $foldStats,
            'outer_train_ratings' => count($outerTrain),
            'frozen_v18_cf_weight' => $v18CfWeight,
            'original_configuration' => $original,
            'selected_configuration' => $fixed,
            'stages' => $stages,
            'comparison_at_10' => [
                'original_60_40_or_snapshot' => $originalAt10,
                'v18_weight_only' => $v18Only,
                'v19_staged_tuned' => $tuned,
            ],
            'top_k_sensitivity' => $sensitivity,
            'evaluated_configurations' => count($cache),
            'notes' => [
                'Pencarian bertahap (one-factor-at-a-time), bukan pencarian seluruh kombinasi parameter.',
                'NDCG@10 untuk memilih neighbor, min_common dan shrinkage; Top-K hanya analisis sensitivitas, bukan parameter yang dituning lewat metrik berbeda.',
                'Ketiga fold memakai split inner yang sama dengan v18 dan diturunkan HANYA dari OUTER TRAIN v16.',
                'Bobot v18 dibekukan dan tidak dicari ulang pada v19; analisis v18 dan v19 tetap menggunakan data validasi yang pernah diperiksa.',
                'Skor gabungan Hybrid memakai adaptive base_cf_weight; kontribusi CF aktual tergantung rating dan dukungan tetangga.',
                'Dataset adalah sintetis yang didasarkan pada genre, berpotensi menguntungkan CBF. Hasil bukan klaim pada pengguna nyata.',
                'Hasil tidak mengubah model, rating, antrean, atau konfigurasi produksi.',
            ],
        ];
    }

    private static function aggregate(array $foldRows): array
    {
        $result = [];
        foreach (['precision_at_k', 'recall_at_k', 'ndcg_at_k', 'coverage_at_k'] as $metric) {
            $weighted = 0.0;
            $denom = 0;
            foreach ($foldRows as $f) {
                $m = $f['hybrid'];
                if ($m[$metric] === null) continue;
                $w = $metric === 'coverage_at_k' ? 1 : (int)$m['ranking_users_evaluated'];
                if ($w <= 0) continue;
                $weighted += $m[$metric] * $w;
                $denom += $w;
            }
            $result[$metric] = $denom ? round($weighted / $denom, 6) : null;
        }
        $result['evaluated_user_folds'] = array_sum(array_map(
            static fn(array $f): int => (int)$f['hybrid']['ranking_users_evaluated'], $foldRows
        ));
        $result['ubcf_ranking_user_folds_with_candidates'] = array_sum(array_map(
            static fn(array $f): int => (int)$f['ubcf']['ranking_users_with_candidates'], $foldRows
        ));
        $result['validation_folds'] = count($foldRows);
        return $result;
    }
}
