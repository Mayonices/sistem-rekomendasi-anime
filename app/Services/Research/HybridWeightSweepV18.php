<?php

declare(strict_types=1);

namespace App\Services\Research;

use InvalidArgumentException;

/**
 * NOCTURNE v18: offline, deterministic sweep of the adaptive base CF weight.
 * Only OUTER TRAIN may be passed. Repeated inner validation folds select a weight;
 * v16's already-inspected OUTER TEST is never used or evaluated here.
 * No Laravel dependencies, database, queue, or online model writes.
 */
final class HybridWeightSweepV18
{
    private const WEIGHTS = [0.0, 0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9, 1.0];

    public static function run(
        array $outerTrain,
        array $vectors,
        array $config,
        string $seed,
        int $topK = 10,
        int $threshold = 8,
        int $folds = 3
    ): array {
        if (count($outerTrain) < 30 || !$vectors || $topK < 1 || $topK > 30 ||
            $threshold < 1 || $threshold > 10 || $folds < 1 || $folds > 5 ||
            !preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $seed)) {
            throw new InvalidArgumentException('Konfigurasi eksperimen bobot Hybrid tidak valid.');
        }
        $accumulated = [];
        foreach (self::WEIGHTS as $weight) {
            $key = self::weightKey($weight);
            $accumulated[$key] = ['weight' => $weight, 'folds' => [], 'users_evaluated' => 0];
        }
        $foldStats = [];
        for ($fold = 1; $fold <= $folds; $fold++) {
            // Distinct, reproducible inner splits; each derived ONLY from outer train.
            $split = RatingHoldoutSplitter::split(
                $outerTrain, 'v18-inner-'.$fold.'-'.$seed, 0.25, 5, 3, 1
            );
            if (!$split['test']) {
                throw new InvalidArgumentException('Data TRAIN v16 belum cukup untuk inner validation.');
            }
            $foldStats[] = [
                'fold' => $fold,
                'train_ratings' => count($split['train']),
                'validation_ratings' => count($split['test']),
                'train_users' => count(array_unique(array_column($split['train'], 'user_id'))),
                'validation_users' => count(array_unique(array_column($split['test'], 'user_id'))),
            ];
            foreach (self::WEIGHTS as $weight) {
                $cfg = $config;
                $cfg['base_cf_weight'] = $weight;
                $evaluation = OfflineResearchEvaluator::evaluate(
                    $split['train'], $split['test'], $vectors, $cfg, $topK, $threshold
                );
                $m = $evaluation['method_metrics']['hybrid'];
                $key = self::weightKey($weight);
                $accumulated[$key]['folds'][] = [
                    'precision_at_k' => $m['precision_at_k'],
                    'recall_at_k' => $m['recall_at_k'],
                    'ndcg_at_k' => $m['ndcg_at_k'],
                    'coverage_at_k' => $m['coverage_at_k'],
                    'ranking_users_evaluated' => (int)$m['ranking_users_evaluated'],
                ];
                $accumulated[$key]['users_evaluated'] += (int)$m['ranking_users_evaluated'];
            }
        }
        $results = [];
        foreach (array_values($accumulated) as $row) {
            $n = (int)$row['users_evaluated'];
            $foldRows = $row['folds'];
            $stats = ['base_cf_weight' => $row['weight'], 'cbf_base_weight' => round(1.0-$row['weight'],1)];
            foreach (['precision_at_k','recall_at_k','ndcg_at_k','coverage_at_k'] as $metric) {
                $sum = 0.0;
                $den = 0;
                $measured = [];
                foreach ($foldRows as $values) {
                    $v = $values[$metric];
                    if ($v === null) continue;
                    // Ranking averages are weighted by eligible validation users;
                    // coverage is per-fold catalog coverage and uses equal fold weights.
                    $w = $metric === 'coverage_at_k' ? 1 : (int)$values['ranking_users_evaluated'];
                    if (!$w) continue;
                    $sum += $v * $w;
                    $den += $w;
                    $measured[] = (float)$v;
                }
                $stats[$metric] = $den > 0 ? round($sum / $den,6) : null;
                if ($metric === 'ndcg_at_k') {
                    $avg = $measured ? array_sum($measured) / count($measured) : 0;
                    $stats['ndcg_fold_std'] = $measured
                        ? round(sqrt(array_sum(array_map(
                            static fn(float $v): float => ($v-$avg)*($v-$avg), $measured
                        ))/count($measured)),6)
                        : null;
                }
            }
            $stats['evaluated_user_folds'] = $n;
            $stats['validation_folds'] = count($foldRows);
            $results[] = $stats;
        }
        if (!$results || max(array_column($results,'evaluated_user_folds')) === 0) {
            throw new InvalidArgumentException('Tidak ada User dengan rating VALIDASI relevan. Buat dataset sintetis baru atau gunakan ambang relevansi lebih rendah.');
        }
        $eligible = array_values(array_filter($results,static fn(array $r):bool => $r['ndcg_at_k'] !== null));
        usort($eligible,static function(array $a,array $b):int {
            // Rank by mean validation NDCG, then precision, recall;
            // prefer lower CF weight when performance is indistinguishable.
            return ($b['ndcg_at_k'] <=> $a['ndcg_at_k'])
                ?: ($b['precision_at_k'] <=> $a['precision_at_k'])
                ?: ($b['recall_at_k'] <=> $a['recall_at_k'])
                ?: ($a['base_cf_weight'] <=> $b['base_cf_weight']);
        });
        $best = $eligible[0];
        $baseline = current(array_filter($results,static fn(array $r):bool => $r['base_cf_weight'] === 0.6));
        return [
            'selection_metric' => 'mean_ndcg_at_k',
            'top_k' => $topK,
            'relevance_threshold' => $threshold,
            'fold_count' => $folds,
            'inner_split_ratio' => 0.25,
            'outer_train_ratings' => count($outerTrain),
            'fold_stats' => $foldStats,
            'results' => $results,
            'selected' => $best,
            'baseline' => $baseline,
            'notes' => [
                'Bobot adalah base_cf_weight untuk adaptive Hybrid; bobot aktual per kandidat dapat lebih rendah.',
                'Inner validation menggunakan TRAIN v16 saja; TEST v16 sama sekali tidak digunakan untuk memilih bobot.',
                'Perulangan inner holdout bukan sampel independen; metrik antar-fold bisa berkorelasi.',
                'Nilai 0.0 dan 1.0 pada adaptive Hybrid tidak selalu identik dengan metode CBF/UBCF murni karena fallback.',
                'MAE/RMSE tidak dihitung untuk skor ranking Hybrid; metrik valid adalah Precision, Recall, NDCG, Coverage.',
                'Dataset sintetis dibuat dengan preferensi genre, sehingga dapat memihak metode konten.',
                'Hasil seleksi tidak mengubah konfigurasi online dan bukan klaim performa pada responden nyata.',
            ],
        ];
    }

    private static function weightKey(float $weight): string
    {
        return number_format($weight,1,'.','');
    }
}
