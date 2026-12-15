<?php

declare(strict_types=1);

namespace App\Services\Research;

/**
 * Read-only projection of saved v16/v18/v19 experimental snapshots.
 * This class never computes a new recommendation or touches the database.
 */
final class ResearchResultsV20
{
    private const METHODS = ['ubcf', 'cbf', 'hybrid', 'popularity'];
    private const METRICS = ['precision_at_k', 'recall_at_k', 'ndcg_at_k', 'coverage_at_k'];

    private static function isReport(?array $data, string $type): bool
    {
        return $data !== null && ($data['type'] ?? null) === $type
            && (int) ($data['schema_version'] ?? 0) === 1;
    }

    private static function sameFingerprint(array $source, ?array $candidate): bool
    {
        return $candidate !== null && is_string($source['fingerprint'] ?? null)
            && ($source['fingerprint'] ?? '') !== ''
            && is_string($candidate['source_fingerprint'] ?? null)
            && hash_equals($source['fingerprint'], $candidate['source_fingerprint']);
    }

    private static function finite($value): ?float
    {
        if (!is_numeric($value)) return null;
        $number = (float) $value;
        return is_finite($number) ? $number : null;
    }

    private static function metric($source): array
    {
        $result = [];
        foreach (self::METRICS as $key) {
            $result[$key] = is_array($source) ? self::finite($source[$key] ?? null) : null;
        }
        return $result;
    }

    private static function methodMetrics($evaluation): array
    {
        $all = is_array($evaluation) && is_array($evaluation['method_metrics'] ?? null)
            ? $evaluation['method_metrics'] : [];
        $result = [];
        foreach (self::METHODS as $method) {
            $result[$method] = self::metric($all[$method] ?? null);
            $result[$method]['mae'] = self::finite($all[$method]['mae'] ?? null);
            $result[$method]['rmse'] = self::finite($all[$method]['rmse'] ?? null);
            $result[$method]['evaluated_users'] = is_numeric($all[$method]['ranking_users_evaluated'] ?? null)
                ? (int) $all[$method]['ranking_users_evaluated'] : null;
        }
        return $result;
    }

    /**
     * Returns a non-sensitive UI projection. Never returns v16 rows, user IDs,
     * profile list, genre selections, or catalog metadata.
     */
    public static function compile(?array $v16, ?array $v18, ?array $v19): array
    {
        $has16 = self::isReport($v16, 'SYNTHETIC_ONLY')
            && is_string($v16['fingerprint'] ?? null)
            && $v16['fingerprint'] !== '';
        $has18 = $has16 && self::isReport($v18, 'SYNTHETIC_VALIDATION_ONLY')
            && self::sameFingerprint($v16, $v18)
            && is_array($v18['sweep']['selected'] ?? null)
            && is_array($v18['sweep']['baseline'] ?? null);
        $weight = $has18 ? self::finite($v18['sweep']['selected']['base_cf_weight'] ?? null) : null;
        $has18 = $has18 && $weight !== null && $weight >= 0 && $weight <= 1;
        $v19Weight = self::finite($v19['frozen_v18_cf_weight'] ?? null);
        $has19 = $has18 && self::isReport($v19, 'SYNTHETIC_HYPERPARAM_VALIDATION_ONLY')
            && self::sameFingerprint($v16, $v19)
            && $v19Weight !== null && abs($v19Weight - $weight) < 1e-8
            && is_array($v19['experiment']['selected_configuration'] ?? null)
            && is_array($v19['experiment']['comparison_at_10'] ?? null);

        $result = [
            'dataset_type' => 'SYNTHETIC_ONLY',
            'notice' => 'Laporan eksploratif dataset sintetis, bukan hasil responden nyata atau evaluasi final independen.',
            'availability' => [
                'v16' => $has16 ? 'ready' : ($v16 !== null ? 'invalid' : 'missing'),
                'v18' => $has18 ? 'ready' : ($v18 !== null ? 'outdated' : 'missing'),
                'v19' => $has19 ? 'ready' : ($v19 !== null ? 'outdated' : 'missing'),
            ],
            'dataset' => null,
            'holdout' => null,
            'weight_experiment' => null,
            'hyperparameter_experiment' => null,
            'validation_comparison' => null,
            'methodology' => [
                'v16' => 'Evaluasi holdout per User; TEST v16 sebelumnya telah ditinjau. Jangan menyebutnya TEST baru yang independen.',
                'v18_v19' => 'v18 dan v19 memakai inner validation dari OUTER TRAIN yang sama. Pemilihan parameter terjadi pada data validasi tersebut; peningkatan dapat optimistis.',
                'data_bias' => 'Rating sintetis dihasilkan dengan kecenderungan genre. Kondisi ini dapat menguntungkan Content-Based Filtering.',
                'production' => 'Dashboard ini hanya membaca berkas hasil eksperimen. Data rating nyata, skor komunitas, model produksi dan Queue tidak diubah.',
            ],
        ];
        if (!$has16) return $result;

        $summary = is_array($v16['summary'] ?? null) ? $v16['summary'] : [];
        $split = is_array($v16['split'] ?? null) ? $v16['split'] : [];
        $evaluation = is_array($v16['evaluation'] ?? null) ? $v16['evaluation'] : null;
        $result['dataset'] = [
            'seed' => (string) ($v16['seed'] ?? ''),
            'fingerprint' => (string) $v16['fingerprint'],
            'created_at' => $v16['created_at'] ?? null,
            'users' => (int) ($summary['users'] ?? 0),
            'anime' => (int) ($summary['anime'] ?? 0),
            'ratings' => (int) ($summary['ratings'] ?? 0),
            'ratings_per_user' => (int) ($summary['ratings_per_user'] ?? 0),
            'density' => self::finite($summary['density'] ?? null),
            'covered_items' => (int) ($summary['covered_items'] ?? 0),
            'train_ratings' => (int) ($split['train_ratings'] ?? 0),
            'test_ratings' => (int) ($split['test_ratings'] ?? 0),
        ];
        $result['holdout'] = $evaluation === null ? null : [
            'top_k' => (int) ($v16['top_k'] ?? 10),
            'threshold' => (int) ($v16['relevance_threshold'] ?? 8),
            'methods' => self::methodMetrics($evaluation),
            'users_with_relevant_test' => (int) ($evaluation['summary']['users_with_relevant_test'] ?? 0),
            'users_without_relevant_test' => (int) ($evaluation['summary']['users_without_relevant_test'] ?? 0),
        ];
        if (!$has18) return $result;

        $sweep = $v18['sweep'];
        $rows = [];
        foreach (array_slice(is_array($sweep['results'] ?? null) ? $sweep['results'] : [], 0, 50) as $row) {
            if (!is_array($row)) continue;
            $rows[] = [
                'cf_weight' => self::finite($row['base_cf_weight'] ?? null),
                'cbf_weight' => self::finite($row['cbf_base_weight'] ?? null),
                ...self::metric($row),
            ];
        }
        $result['weight_experiment'] = [
            'created_at' => $v18['created_at'] ?? null,
            'fold_count' => (int) ($sweep['fold_count'] ?? 0),
            'top_k' => (int) ($sweep['top_k'] ?? 10),
            'selected' => ['cf_weight' => $weight, ...self::metric($sweep['selected'])],
            'baseline' => [
                'cf_weight' => self::finite($sweep['baseline']['base_cf_weight'] ?? null),
                ...self::metric($sweep['baseline']),
            ],
            'results' => $rows,
        ];
        $result['validation_comparison'] = [
            'reference_top_k' => 10,
            'rows' => [
                ['name' => 'Baseline 60:40', ...self::metric($sweep['baseline'])],
                ['name' => 'Bobot v18', ...self::metric($sweep['selected'])],
            ],
        ];
        if (!$has19) return $result;

        $exp = $v19['experiment'];
        $selected = is_array($exp['selected_configuration'] ?? null) ? $exp['selected_configuration'] : [];
        $comparison = $exp['comparison_at_10'];
        $sensitivity = [];
        foreach (array_slice(is_array($exp['top_k_sensitivity'] ?? null) ? $exp['top_k_sensitivity'] : [], 0, 20) as $row) {
            if (!is_array($row)) continue;
            $sensitivity[] = [
                'top_k' => (int) ($row['top_k'] ?? 0),
                'baseline' => self::metric($row['original'] ?? null),
                'v18' => self::metric($row['v18_weight_only'] ?? null),
                'v19' => self::metric($row['tuned'] ?? null),
            ];
        }
        $result['hyperparameter_experiment'] = [
            'created_at' => $v19['created_at'] ?? null,
            'fold_count' => (int) ($exp['fold_count'] ?? 0),
            'evaluated_configurations' => (int) ($exp['evaluated_configurations'] ?? 0),
            'selected' => [
                'cf_weight' => $weight,
                'neighbors_k' => (int) ($selected['neighbors_k'] ?? 0),
                'min_common_ratings' => (int) ($selected['min_common_ratings'] ?? 0),
                'shrinkage_lambda' => self::finite($selected['shrinkage_lambda'] ?? null),
            ],
            'top_k_sensitivity' => $sensitivity,
            'notes' => [
                'Pencarian parameter dilakukan bertahap, bukan grid search menyeluruh.',
                'Top-K adalah analisis sensitivitas. NDCG@5 dan NDCG@20 tidak digunakan untuk memilih K melalui perbandingan lintas K.',
            ],
        ];
        $result['validation_comparison'] = [
            'reference_top_k' => 10,
            'rows' => [
                ['name' => 'Baseline 60:40', ...self::metric($comparison['original_60_40_or_snapshot'] ?? null)],
                ['name' => 'Bobot v18', ...self::metric($comparison['v18_weight_only'] ?? null)],
                ['name' => 'Parameter v19', ...self::metric($comparison['v19_staged_tuned'] ?? null)],
            ],
        ];
        return $result;
    }

    /** CSV is made from the curated projection: no raw user/item rating rows. */
    public static function csvRows(array $projection): array
    {
        $rows = [['dataset_type', 'section', 'variant', 'metric', 'value', 'source_split']];
        $dataset = $projection['dataset'] ?? null;
        if ($dataset !== null) {
            foreach (['users', 'anime', 'ratings', 'density', 'covered_items', 'train_ratings', 'test_ratings'] as $metric) {
                $rows[] = ['SYNTHETIC_ONLY', 'dataset', 'v16', $metric, $dataset[$metric] ?? '', 'OUTER_SPLIT'];
            }
        }
        if (isset($projection['holdout']['methods'])) {
            foreach ($projection['holdout']['methods'] as $method => $metrics) {
                foreach (array_merge(self::METRICS, ['mae', 'rmse']) as $metric) {
                    $rows[] = ['SYNTHETIC_ONLY', 'method_comparison', $method, $metric,
                        $metrics[$metric] ?? '', 'V16_OUTER_TEST_PREVIOUSLY_VIEWED'];
                }
            }
        }
        foreach (($projection['validation_comparison']['rows'] ?? []) as $variant) {
            foreach (self::METRICS as $metric) {
                $rows[] = ['SYNTHETIC_ONLY', 'validation_comparison', $variant['name'], $metric,
                    $variant[$metric] ?? '', 'V18_V19_INNER_VALIDATION'];
            }
        }
        if (isset($projection['hyperparameter_experiment']['selected'])) {
            foreach ($projection['hyperparameter_experiment']['selected'] as $key => $value) {
                $rows[] = ['SYNTHETIC_ONLY', 'v19_selected', 'staged_search', $key, $value,
                    'V18_V19_INNER_VALIDATION'];
            }
        }
        return $rows;
    }
}
