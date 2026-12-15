<?php

declare(strict_types=1);
namespace App\Services\Research;

use InvalidArgumentException;

/** Synthetic only; no database, live users, queue or global PRNG. */
final class SyntheticDatasetV16
{
    private static function unit(string $key): float
    {
        return hexdec(substr(hash('sha256', $key), 0, 7)) / 268435456.0;
    }

    /** Catalog entries: id, title, genres (unique slug strings). */
    public static function generate(array $catalog, int $users, int $perUser, string $seed): array
    {
        $n = count($catalog);
        if ($n < 6 || $n > 300 || $users < 5 || $users > 100 || $perUser < 5
            || $perUser >= $n || $perUser > 100 || $users * $perUser < $n
            || !preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $seed)) {
            throw new InvalidArgumentException('Gunakan 6–300 anime, 5–100 User, 5–100 rating per User (kurang dari jumlah anime), dan total rating minimal jumlah anime.');
        }
        $items = []; $genres = [];
        foreach ($catalog as $item) {
            $id = (int) $item['id'];
            if ($id < 1 || isset($items[$id])) throw new InvalidArgumentException('ID katalog tidak valid atau duplikat.');
            $items[$id] = array_values(array_unique(array_map('strval', $item['genres'])));
            foreach ($items[$id] as $genre) $genres[$genre] = true;
        }
        ksort($items, SORT_NUMERIC);
        $genreList = array_keys($genres); sort($genreList, SORT_STRING);
        if (!$genreList) throw new InvalidArgumentException('Katalog belum mempunyai genre.');
        $order = array_keys($items);
        usort($order, fn($a,$b) => self::unit("$seed:coverage:$a") <=> self::unit("$seed:coverage:$b") ?: $a <=> $b);
        $selected = array_fill(1, $users, []);
        // Balanced initial coverage: no duplicate per user, never exceeds perUser.
        foreach ($order as $i => $id) $selected[1 + $i % $users][$id] = true;
        $rows = []; $profiles = []; $counts = array_fill_keys($order, 0); $hist = array_fill(1, 10, 0);
        for ($u = 1; $u <= $users; $u++) {
            $preferred = $genreList;
            usort($preferred, fn($a,$b) => self::unit("$seed:genre:$u:$a") <=> self::unit("$seed:genre:$u:$b") ?: strcmp($a,$b));
            $preferred = array_slice($preferred, 0, 2);
            $profiles[] = ['synthetic_user_id' => sprintf('SIM-%03d',$u), 'favorite_genres' => $preferred];
            $candidate = array_keys($items);
            $weight = fn($id) => self::unit("$seed:watch:$u:$id") + 0.35 * count(array_intersect($preferred, $items[$id]));
            usort($candidate, fn($a,$b) => $weight($b) <=> $weight($a) ?: $a <=> $b);
            foreach ($candidate as $id) {
                if (count($selected[$u]) >= $perUser) break;
                $selected[$u][$id] = true;
            }
            ksort($selected[$u], SORT_NUMERIC);
            foreach ($selected[$u] as $id => $_) {
                $match = count(array_intersect($preferred, $items[$id]));
                $quality = 1.8 * (self::unit("$seed:quality:$id") - .5);
                $bias = 1.6 * (self::unit("$seed:bias:$u") - .5);
                $noise = 4.8 * (self::unit("$seed:noise:$u:$id") - .5);
                $rating = max(1, min(10, (int) round(5.2 + 1.5*$match + $quality + $bias + $noise)));
                $rows[] = ['user_id'=>$u,'anime_id'=>$id,'rating'=>$rating];
                $counts[$id]++; $hist[$rating]++;
            }
        }
        ksort($counts, SORT_NUMERIC);
        return ['rows'=>$rows, 'profiles'=>$profiles, 'item_counts'=>$counts, 'distribution'=>$hist,
            'summary'=>['users'=>$users,'anime'=>$n,'ratings'=>count($rows),'ratings_per_user'=>$perUser,
                'density'=>round(count($rows)/($users*$n),6),'covered_items'=>count(array_filter($counts)),
                'min_item_ratings'=>min($counts),'max_item_ratings'=>max($counts)]];
    }
}
