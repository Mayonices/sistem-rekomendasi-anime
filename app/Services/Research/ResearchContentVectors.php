<?php

declare(strict_types=1);

namespace App\Services\Research;

/** Vektor konten TF-IDF kompatibel ContentVectorBuilder v1, dibangun hanya di memori. */
final class ResearchContentVectors
{
    public static function fromCatalog(iterable $items): array
    {
        $documents = [];
        $df = [];
        foreach ($items as $item) {
            $terms = [];
            foreach ($item->genres as $genre) $terms['genre:' . $genre->slug] = 3.0;
            foreach ($item->themes as $theme) $terms['theme:' . $theme->slug] = 2.0;
            foreach ($item->studios as $studio) $terms['studio:' . $studio->slug] = 0.8;
            $synopsis = mb_strtolower(strip_tags((string) $item->synopsis));
            $tokens = preg_split('/[^\pL\pN]+/u', $synopsis, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $stop = ['dengan', 'yang', 'untuk', 'para', 'adalah', 'akan', 'dari', 'dalam', 'oleh', 'pada', 'this', 'that', 'with', 'from', 'they', 'their', 'about', 'into', 'and', 'the'];
            foreach (array_slice($tokens, 0, 160) as $token) {
                if (mb_strlen($token) < 4 || in_array($token, $stop, true)) continue;
                $key = 'syn:' . $token;
                $terms[$key] = min(1.2, ($terms[$key] ?? 0.0) + 0.20);
            }
            $documents[(int) $item->id] = $terms;
            foreach (array_keys($terms) as $term) $df[$term] = ($df[$term] ?? 0) + 1;
        }
        $n = count($documents);
        $vectors = [];
        foreach ($documents as $animeId => $terms) {
            $vector = [];
            foreach ($terms as $term => $tf) {
                $idf = log(($n + 1) / (($df[$term] ?? 0) + 1));
                $weighted = (float) $tf * $idf;
                if ($weighted > 0.0) $vector[$term] = round($weighted, 8);
            }
            $vectors[$animeId] = $vector;
        }
        ksort($vectors, SORT_NUMERIC);
        return $vectors;
    }
}
