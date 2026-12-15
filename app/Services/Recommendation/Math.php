<?php
namespace App\Services\Recommendation;

final class Math
{
    public static function clamp(float $value, float $min=0.0, float $max=1.0): float
    { return max($min, min($max, $value)); }

    /** Pearson hanya pada rating anime yang sama-sama dinilai. Null untuk variansi nol. */
    public static function pearson(array $a, array $b, int $minCommon=3): ?array
    {
        $common = array_intersect_key($a, $b);
        $n = count($common);
        if ($n < $minCommon) return null;
        $av = array_values($common);
        $bv = array_map(fn($id) => (float)$b[$id], array_keys($common));
        $meanA = array_sum($av) / $n;
        $meanB = array_sum($bv) / $n;
        $num = 0.0; $denA = 0.0; $denB = 0.0;
        for ($i=0; $i<$n; $i++) {
            $da = (float)$av[$i] - $meanA; $db = (float)$bv[$i] - $meanB;
            $num += $da * $db; $denA += $da*$da; $denB += $db*$db;
        }
        if ($denA <= 0 || $denB <= 0) return null;
        return ['similarity'=>$num / sqrt($denA*$denB), 'common'=>$n];
    }

    public static function cosine(array $a, array $b): float
    {
        if (!$a || !$b) return 0.0;
        $dot = 0.0; $aa = 0.0; $bb = 0.0;
        foreach ($a as $key=>$v) { $v=(float)$v; $aa += $v*$v; $dot += $v*(float)($b[$key]??0); }
        foreach ($b as $v) $bb += (float)$v*(float)$v;
        return ($aa>0 && $bb>0) ? self::clamp($dot / sqrt($aa*$bb)) : 0.0;
    }
}
