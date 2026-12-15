<?php

declare(strict_types=1);

namespace App\Services\Research;

use App\Services\Recommendation\Math;
use InvalidArgumentException;

/**
 * Evaluasi OFFLINE murni; tidak mengakses DB dan tidak menulis rekomendasi online.
 * Semua kemiripan, profil, dan baseline dipelajari dari TRAIN saja.
 * Vektor konten bersumber dari metadata item, bukan rating test.
 */
final class OfflineResearchEvaluator
{
    public static function evaluate(
        array $trainRows,
        array $testRows,
        array $vectors,
        array $config,
        int $k = 10,
        int $threshold = 8
    ): array {
        if ($k < 1 || $k > 100 || $threshold < 1 || $threshold > 10 || !$vectors) {
            throw new InvalidArgumentException('Top-K, threshold, atau vektor konten tidak valid.');
        }

        $train = [];
        $test = [];
        $used = [];
        $catalog = [];
        foreach ($vectors as $animeId => $vector) {
            $id = (int) $animeId;
            if ($id > 0) $catalog[$id] = is_array($vector) ? $vector : [];
        }
        if (!$catalog) throw new InvalidArgumentException('Tidak ada anime publik yang valid.');

        foreach (['TRAIN' => $trainRows, 'TEST' => $testRows] as $type => $rows) {
            foreach ($rows as $row) {
                $userId = (int) ($row['user_id'] ?? 0);
                $animeId = (int) ($row['anime_id'] ?? 0);
                $rating = (int) ($row['rating'] ?? 0);
                if ($userId < 1 || !isset($catalog[$animeId]) || $rating < 1 || $rating > 10) {
                    throw new InvalidArgumentException('Data ' . $type . ' memiliki User, anime, atau rating tidak valid.');
                }
                $key = $userId . ':' . $animeId;
                if (isset($used[$key])) throw new InvalidArgumentException('Kebocoran data: pasangan User–Anime ditemukan lebih dari sekali pada TRAIN/TEST.');
                $used[$key] = true;
                if ($type === 'TRAIN') $train[$userId][$animeId] = (float) $rating;
                else $test[$userId][$animeId] = (float) $rating;
            }
        }
        if (!$test) throw new InvalidArgumentException('Tidak ada rating TEST untuk dievaluasi.');
        foreach ($test as $userId => $_) {
            if (empty($train[$userId])) throw new InvalidArgumentException('User TEST tidak memiliki rating TRAIN.');
        }

        $settings = array_merge([
            'neighbors_k' => 20,
            'min_common_ratings' => 3,
            'shrinkage_lambda' => 10,
            'base_cf_weight' => 0.6,
            'minimum_ratings_for_full_cf' => 10,
            'minimum_neighbors_for_full_cf' => 5,
        ], $config);
        $settings['neighbors_k'] = max(1, min(100, (int) $settings['neighbors_k']));
        $settings['min_common_ratings'] = max(2, min(30, (int) $settings['min_common_ratings']));
        $settings['shrinkage_lambda'] = max(0.0, (float) $settings['shrinkage_lambda']);
        $settings['base_cf_weight'] = Math::clamp((float) $settings['base_cf_weight']);
        $settings['minimum_ratings_for_full_cf'] = max(1, (int) $settings['minimum_ratings_for_full_cf']);
        $settings['minimum_neighbors_for_full_cf'] = max(1, (int) $settings['minimum_neighbors_for_full_cf']);

        $trainTotals = [];
        foreach ($train as $userRows) {
            foreach ($userRows as $animeId => $rating) {
                $trainTotals[$animeId]['sum'] = ($trainTotals[$animeId]['sum'] ?? 0.0) + $rating;
                $trainTotals[$animeId]['count'] = ($trainTotals[$animeId]['count'] ?? 0) + 1;
            }
        }
        $methods = ['ubcf', 'cbf', 'hybrid', 'popularity'];
        $stats = [];
        foreach ($methods as $method) {
            $stats[$method] = [
                'precision' => [], 'recall' => [], 'ndcg' => [], 'covered_items' => [],
                'rated_errors' => [], 'user_with_nonempty_ranking' => 0, 'test_ratings_scored' => 0,
            ];
        }
        $userCountWithRelevant = 0;
        $userCountWithoutRelevant = 0;
        $ratingsTest = 0;

        foreach ($test as $userId => $heldOut) {
            $mine = $train[$userId];
            $myAverage = array_sum($mine) / count($mine);
            $neighbors = [];
            foreach ($train as $otherId => $otherRatings) {
                if ($otherId === $userId) continue;
                $similarity = Math::pearson($mine, $otherRatings, $settings['min_common_ratings']);
                if ($similarity === null) continue;
                $shrunk = (float) $similarity['similarity'] * $similarity['common'] /
                    ($similarity['common'] + $settings['shrinkage_lambda']);
                if ($shrunk > 0.0) $neighbors[$otherId] = $shrunk;
            }
            arsort($neighbors, SORT_NUMERIC);
            $neighbors = array_slice($neighbors, 0, $settings['neighbors_k'], true);

            // Hanya rating TRAIN >= 7. Preferensi genre saat ini sengaja TIDAK digunakan,
            // sebab kemungkinan diperbarui setelah rating TEST dan menimbulkan leakage waktu.
            $profile = [];
            $positiveWeight = 0.0;
            foreach ($mine as $animeId => $rating) {
                if ($rating < 7 || !$catalog[$animeId]) continue;
                $weight = max(0.0, $rating - 6);
                foreach ($catalog[$animeId] as $token => $value) {
                    $profile[$token] = ($profile[$token] ?? 0.0) + $weight * (float) $value;
                }
                $positiveWeight += $weight;
            }
            if ($positiveWeight > 0.0) {
                foreach ($profile as $token => $value) $profile[$token] = $value / $positiveWeight;
            }
            $rankings = array_fill_keys($methods, []);
            $predictions = [];

            foreach ($catalog as $animeId => $vector) {
                // TRAIN anime tidak boleh menjadi kandidat rekomendasi evaluasi.
                if (isset($mine[$animeId])) continue;
                $cb = $profile ? Math::cosine($profile, $vector) : null;
                $num = 0.0;
                $den = 0.0;
                $support = 0;
                foreach ($neighbors as $peerId => $sim) {
                    if (!isset($train[$peerId][$animeId])) continue;
                    $peerAverage = array_sum($train[$peerId]) / count($train[$peerId]);
                    $num += $sim * ($train[$peerId][$animeId] - $peerAverage);
                    $den += abs($sim);
                    $support++;
                }
                $predicted = $den > 0.0 ? Math::clamp($myAverage + $num / $den, 1.0, 10.0) : null;
                $cf = $predicted === null ? null : ($predicted - 1.0) / 9.0;
                if ($predicted !== null) $predictions[$animeId] = $predicted;

                $count = $trainTotals[$animeId]['count'] ?? 0;
                $mean = $count > 0 ? $trainTotals[$animeId]['sum'] / $count : 5.0;
                // Fallback netral jika tanpa TRAIN; tidak mengambil skor dari data TEST.
                $popularity = Math::clamp(0.75 * ($mean / 10.0) +
                    0.25 * min(1.0, log(1.0 + $count) / log(101.0)));
                if ($cf !== null) $rankings['ubcf'][$animeId] = $cf;
                if ($cb !== null) $rankings['cbf'][$animeId] = $cb;
                $cfWeight = ($cf !== null && $cb !== null)
                    ? $settings['base_cf_weight']
                        * min(1.0, count($mine) / $settings['minimum_ratings_for_full_cf'])
                        * min(1.0, $support / $settings['minimum_neighbors_for_full_cf'])
                    : ($cf !== null ? 1.0 : 0.0);
                $rankings['hybrid'][$animeId] = ($cf === null && $cb === null)
                    ? $popularity : $cfWeight * ($cf ?? 0.0) + (1.0 - $cfWeight) * ($cb ?? 0.0);
                $rankings['popularity'][$animeId] = $popularity;
            }

            $ratingsTest += count($heldOut);
            // Hanya UBCF memiliki prediksi eksplisit dalam skala rating 1-10.
            foreach ($heldOut as $animeId => $actual) {
                if (isset($predictions[$animeId])) {
                    $stats['ubcf']['rated_errors'][] = $predictions[$animeId] - $actual;
                    $stats['ubcf']['test_ratings_scored']++;
                }
            }

            $relevant = array_keys(array_filter($heldOut, static fn (float $rating): bool => $rating >= $threshold));
            if (!$relevant) {
                $userCountWithoutRelevant++;
                continue; // Precision/Recall/NDCG tidak didefinisikan jika User tidak punya relevansi TEST.
            }
            $userCountWithRelevant++;
            $relevantLookup = array_fill_keys($relevant, true);
            foreach ($rankings as $method => $scores) {
                $rankedIds = array_keys($scores);
                usort($rankedIds, static fn (int $a, int $b): int =>
                    ($scores[$b] <=> $scores[$a]) ?: ($a <=> $b));
                $top = array_slice($rankedIds, 0, $k);
                if ($top) $stats[$method]['user_with_nonempty_ranking']++;
                $hits = 0;
                $dcg = 0.0;
                foreach ($top as $rank => $animeId) {
                    $stats[$method]['covered_items'][$animeId] = true;
                    if (isset($relevantLookup[$animeId])) {
                        $hits++;
                        $dcg += 1.0 / log($rank + 2.0, 2.0);
                    }
                }
                $ideal = 0.0;
                for ($j = 0; $j < min($k, count($relevant)); $j++) {
                    $ideal += 1.0 / log($j + 2.0, 2.0);
                }
                // Denominator K tetap meskipun kandidat < K; konsisten untuk seluruh metode.
                $stats[$method]['precision'][] = $hits / $k;
                $stats[$method]['recall'][] = $hits / count($relevant);
                $stats[$method]['ndcg'][] = $ideal > 0.0 ? $dcg / $ideal : 0.0;
            }
        }

        $out = [];
        foreach ($stats as $method => $stat) {
            $avg = static fn (array $values): ?float => $values
                ? array_sum($values) / count($values) : null;
            $errors = $stat['rated_errors'];
            $mae = $errors ? $avg(array_map('abs', $errors)) : null;
            $mse = $errors ? $avg(array_map(static fn (float $e): float => $e * $e, $errors)) : null;
            $out[$method] = [
                'precision_at_k' => self::rounded($avg($stat['precision'])),
                'recall_at_k' => self::rounded($avg($stat['recall'])),
                'ndcg_at_k' => self::rounded($avg($stat['ndcg'])),
                'coverage_at_k' => self::rounded(count($stat['covered_items']) / count($catalog)),
                'ranking_users_with_candidates' => $stat['user_with_nonempty_ranking'],
                'ranking_users_evaluated' => $userCountWithRelevant,
                'mae' => $method === 'ubcf' ? self::rounded($mae) : null,
                'rmse' => $method === 'ubcf' && $mse !== null ? self::rounded(sqrt($mse)) : null,
                'predicted_test_ratings' => $method === 'ubcf' ? $stat['test_ratings_scored'] : null,
            ];
        }
        $warnings = [];
        if (count($catalog) < 30 || count($test) < 15) {
            $warnings[] = 'Dataset terlalu kecil untuk menyimpulkan keunggulan algoritma.';
        }
        if ($userCountWithRelevant === 0) {
            $warnings[] = 'Tidak ada rating TEST yang memenuhi ambang relevansi; metrik pemeringkatan tidak tersedia.';
        }
        if ($out['ubcf']['predicted_test_ratings'] === 0) {
            $warnings[] = 'Tidak ada rating TEST yang dapat diprediksi UBCF; MAE/RMSE tidak tersedia.';
        }
        return [
            'method_metrics' => $out,
            'summary' => [
                'catalog_items' => count($catalog),
                'train_users' => count($train),
                'test_users' => count($test),
                'train_ratings' => count($trainRows),
                'test_ratings' => count($testRows),
                'users_with_relevant_test' => $userCountWithRelevant,
                'users_without_relevant_test' => $userCountWithoutRelevant,
            ],
            'notes' => [
                'TEST rating hanya dipakai sebagai label evaluasi; bukan untuk membangun tetangga, profil User, atau baseline.',
                'CBF menggunakan metadata anime dan rating TRAIN >=7; genre preferensi saat ini diabaikan untuk menghindari kebocoran waktu.',
                'Hybrid mengikuti formulasi bobot adaptif engine online; skor kemiripan 0-1 bukan prediksi rating eksplisit.',
                'MAE/RMSE hanya valid untuk prediksi UBCF berskala 1-10 yang memang tersedia.',
                'User tanpa rating TEST relevan dikecualikan dari rata-rata Precision/Recall/NDCG.',
                'Precision@K = hits/K tetap meskipun kandidat kurang dari K; evaluasi menggunakan label relevan rating >= threshold.',
                'Holdout acak per User, bukan uji kronologis; penilaian demo hanya smoke test teknis.',
            ],
            'warnings' => $warnings,
        ];
    }

    private static function rounded(?float $number): ?float
    {
        return $number === null ? null : round($number, 6);
    }
}
