<?php

// Polyfill untuk tester ringan pada PHP CLI tanpa ekstensi mbstring.
// Instalasi Laravel yang sebenarnya tetap memakai mbstring dari PHP pengguna.
if (!function_exists('mb_strlen')) { function mb_strlen(string $value): int { return strlen($value); } }
if (!function_exists('mb_strtolower')) { function mb_strtolower(string $value): string { return strtolower($value); } }
require_once __DIR__.'/../app/Services/Research/CatalogQualityAuditor.php';

use App\Services\Research\CatalogQualityAuditor;

$a = new CatalogQualityAuditor();
$path = __DIR__.'/../database/datasets/CONTOH_QA_V9A_FIKTIF.csv';
$out = $a->inspect($path, 'study2026');
assert($out['rows'] === 2);
assert($out['blocked'] === 0);
assert($out['missing_cover'] === 2);
assert($out['needs_review'] === 0);
assert($out['ready'] === 2);
$existing = [['title_romaji'=>'Sample Harbor', 'source'=>'manual','external_id'=>null,'deleted_at'=>null]];
$out2 = $a->inspect($path, 'study2026', $existing);
assert($out2['duplicates_existing'] === 1);
assert($out2['needs_review'] === 1);
$csv = tempnam(sys_get_temp_dir(), 'noctqa');
file_put_contents($csv, file_get_contents($path)."EXM003,Another Sample,,Action,TV,2023,12,,,Example,,TEEN,1,0\n");
$out3 = $a->inspect($csv, 'study2026');
unlink($csv);
assert($out3['blocked'] === 1);
echo "NOCTURNE v9A tests passed\n";
