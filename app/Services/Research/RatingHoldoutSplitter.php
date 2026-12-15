<?php

declare(strict_types=1);

namespace App\Services\Research;

/**
 * Deterministic, user-stratified random holdout for OFFLINE research.
 * Input rows: [{user_id:int, anime_id:int, rating:int}], unique pairs.
 * No database writes, global RNG changes, or model side effects.
 *
 * Each eligible user retains >= minTrain ratings in training;
 * each item retains >= minItemTrain ratings globally in training.
 * Users below minRatings remain in train for support, but have no test rows.
 */
final class RatingHoldoutSplitter
{
    public static function split(
        array $rows,
        string $seed = '2026',
        float $testRatio = 0.20,
        int $minRatings = 5,
        int $minTrain = 3,
        int $minItemTrain = 1
    ): array {
        if ($testRatio <= 0 || $testRatio > 0.50 || $minTrain < 1 || $minRatings < $minTrain + 1 || $minItemTrain < 1) {
            throw new \InvalidArgumentException('Konfigurasi split tidak valid.');
        }
        $users = [];
        $itemTrainCounts = [];
        $pairs = [];

        foreach ($rows as $row) {
            $user = (int) $row['user_id'];
            $anime = (int) $row['anime_id'];
            $rating = (int) $row['rating'];
            if ($user < 1 || $anime < 1 || $rating < 1 || $rating > 10) {
                throw new \InvalidArgumentException('ID atau rating tidak valid.');
            }
            $pair = $user . ':' . $anime;
            if (isset($pairs[$pair])) {
                throw new \InvalidArgumentException('Pasangan user-anime duplikat dalam dataset.');
            }
            $pairs[$pair] = true;
            $entry = ['user_id' => $user, 'anime_id' => $anime, 'rating' => $rating];
            $users[$user][] = $entry;
            $itemTrainCounts[$anime] = ($itemTrainCounts[$anime] ?? 0) + 1;
        }
        ksort($users, SORT_NUMERIC);
        $testKeys = [];
        $eligible = 0;
        $heldoutUsers = 0;
        $usersBelowThreshold = 0;
        $targetCount = 0;
        $shortfallUsers = 0;

        foreach ($users as $userId => $ratings) {
            $n = count($ratings);
            if ($n < $minRatings) {
                $usersBelowThreshold++;
                continue;
            }
            $eligible++;
            $target = min($n - $minTrain, max(1, (int) round($n * $testRatio, 0, PHP_ROUND_HALF_UP)));
            if ($target < 1) continue;
            $targetCount += $target;
            usort($ratings, static function (array $a, array $b) use ($seed, $userId): int {
                $ha = hash('sha256', $seed . ':' . $userId . ':' . $a['anime_id']);
                $hb = hash('sha256', $seed . ':' . $userId . ':' . $b['anime_id']);
                return strcmp($ha, $hb) ?: ($a['anime_id'] <=> $b['anime_id']);
            });
            $heldout = 0;
            foreach ($ratings as $row) {
                if ($heldout >= $target) break;
                $animeId = $row['anime_id'];
                if ($itemTrainCounts[$animeId] <= $minItemTrain) continue;
                $testKeys[$userId . ':' . $animeId] = true;
                $itemTrainCounts[$animeId]--;
                $heldout++;
            }
            if ($heldout > 0) $heldoutUsers++;
            if ($heldout < $target) $shortfallUsers++;
        }

        $train = [];
        $test = [];
        foreach ($rows as $row) {
            $entry = [
                'user_id' => (int) $row['user_id'],
                'anime_id' => (int) $row['anime_id'],
                'rating' => (int) $row['rating'],
            ];
            $key = $entry['user_id'] . ':' . $entry['anime_id'];
            if (isset($testKeys[$key])) $test[] = $entry;
            else $train[] = $entry;
        }
        $sortRows = static fn (array $a, array $b): int => ($a['user_id'] <=> $b['user_id']) ?: ($a['anime_id'] <=> $b['anime_id']);
        usort($train, $sortRows);
        usort($test, $sortRows);

        return [
            'train' => $train,
            'test' => $test,
            'stats' => [
                'source_ratings' => count($rows),
                'source_users' => count($users),
                'source_items' => count($itemTrainCounts),
                'eligible_test_users' => $eligible,
                'users_with_test' => $heldoutUsers,
                'users_train_only' => $usersBelowThreshold,
                'train_ratings' => count($train),
                'test_ratings' => count($test),
                'desired_test_ratings' => $targetCount,
                'users_below_test_target' => $shortfallUsers,
                'items_with_training_support' => count(array_filter($itemTrainCounts, static fn (int $n) => $n >= $minItemTrain)),
            ],
        ];
    }
}
