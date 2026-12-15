<?php

declare(strict_types=1);

namespace App\Services\Research;

use InvalidArgumentException;

/**
 * Pure, DB-independent inspector for an explicitly Admin-selected cohort.
 * No identifying fields, row-level ratings or user IDs leave this service.
 */
final class RealCohortV21
{
    public static function inspect(array $rows, array $catalogIds): array
    {
        $catalog = [];
        foreach ($catalogIds as $itemId) {
            $id = (int) $itemId;
            if ($id < 1 || isset($catalog[$id])) {
                throw new InvalidArgumentException('Katalog tidak valid atau mengandung ID duplikat.');
            }
            $catalog[$id] = true;
        }
        if (!$catalog) throw new InvalidArgumentException('Katalog anime kosong.');

        $pairs = []; $users = []; $items = []; $histogram = array_fill_keys(range(1, 10), 0);
        foreach ($rows as $r) {
            $user = (int) ($r['user_id'] ?? 0);
            $anime = (int) ($r['anime_id'] ?? 0);
            $rating = (int) ($r['rating'] ?? 0);
            if ($user < 1 || !isset($catalog[$anime]) || $rating < 1 || $rating > 10) {
                throw new InvalidArgumentException('Data rating kohort tidak valid atau di luar katalog publik.');
            }
            $key = $user.':'.$anime;
            if (isset($pairs[$key])) throw new InvalidArgumentException('Rating User–Anime duplikat ditemukan.');
            $pairs[$key] = true;
            $users[$user] = ($users[$user] ?? 0) + 1;
            $items[$anime] = ($items[$anime] ?? 0) + 1;
            $histogram[$rating]++;
        }
        $ratings = count($rows);
        $userCount = count($users);
        $itemCount = count($catalog);
        $warnings = [];
        if ($userCount < 15) $warnings[] = 'Jumlah responden dengan rating kurang dari 15; hasil berpotensi sangat tidak stabil.';
        if ($ratings < 100) $warnings[] = 'Kurang dari 100 rating pada kohort terpilih; evaluasi bersifat eksploratif.';
        if ($itemCount > count($items)) $warnings[] = 'Tidak semua anime publik memperoleh rating dari kohort terpilih.';
        if (!$users || min($users) < 5) $warnings[] = 'Ada User dengan kurang dari lima rating sehingga tidak semua User memenuhi syarat holdout.';
        return [
            'users_with_ratings' => $userCount,
            'catalog_items' => $itemCount,
            'rating_count' => $ratings,
            'rated_items' => count($items),
            'density' => $userCount ? round($ratings / ($userCount * $itemCount), 6) : 0.0,
            'min_ratings_per_user' => $users ? min($users) : 0,
            'max_ratings_per_user' => $users ? max($users) : 0,
            'eligible_holdout_users' => count(array_filter($users, static fn (int $n): bool => $n >= 5)),
            'rating_histogram' => $histogram,
            'warnings' => $warnings,
        ];
    }

    /** Explicit selection must match all retrieved eligible accounts; never silently narrow. */
    public static function validateSelection(array $selectedIds, array $eligibleIds): void
    {
        $selected = array_map('intval', $selectedIds);
        $eligible = array_fill_keys(array_map('intval', $eligibleIds), true);
        if (count($selected) < 2 || count($selected) > 250 || count($selected) !== count(array_unique($selected))) {
            throw new InvalidArgumentException('Pilih 2–250 User berbeda yang telah diverifikasi.');
        }
        foreach ($selected as $id) {
            if ($id < 1 || !isset($eligible[$id])) {
                throw new InvalidArgumentException('Satu atau lebih akun tidak lagi aktif, tidak memenuhi syarat, atau bukan User.');
            }
        }
    }
}
