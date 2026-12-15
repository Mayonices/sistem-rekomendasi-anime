<?php

declare(strict_types=1);

// Fallback hanya untuk fixture ASCII pada runner minimal tanpa ext-mbstring.
// Server Laravel asli tetap memakai mbstring seperti ContentVectorBuilder online.
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $text): string { return strtolower($text); }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $text): int { return strlen($text); }
}

require dirname(__DIR__) . '/app/Services/Recommendation/Math.php';
require dirname(__DIR__) . '/app/Services/Research/RatingHoldoutSplitter.php';
require __DIR__ . '/../app/Services/Research/OfflineResearchEvaluator.php';
require __DIR__ . '/../app/Services/Research/ResearchContentVectors.php';

use App\Services\Research\OfflineResearchEvaluator;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\ResearchContentVectors;

function check(bool $ok, string $message): void {
    if (!$ok) { fwrite(STDERR, "GAGAL: $message\n"); exit(1); }
}

$rows = [];
foreach ([1, 2, 3, 4] as $userId) {
    for ($animeId = 1; $animeId <= 12; $animeId++) {
        $rows[] = ['user_id' => $userId, 'anime_id' => $animeId, 'rating' => (($animeId + 2 * $userId + intdiv($animeId, 3)) % 10) + 1];
    }
}
$rows[] = ['user_id' => 5, 'anime_id' => 1, 'rating' => 9];
$rows[] = ['user_id' => 5, 'anime_id' => 2, 'rating' => 7];
$split = RatingHoldoutSplitter::split($rows);
check(count($split['train']) === 42, '42 TRAIN dari 50 rating');
check(count($split['test']) === 8, '8 TEST dari 50 rating');
$vector = [];
for ($animeId = 1; $animeId <= 12; $animeId++) {
    $vector[$animeId] = ['genre:'.($animeId % 3) => 0.4, 'syn:key'.($animeId % 5) => 0.7];
}
$config = [];
$out = OfflineResearchEvaluator::evaluate($split['train'], $split['test'], $vector, $config, 5, 8);
check($out['summary']['train_ratings'] === 42, 'jumlah TRAIN sesuai');
check($out['summary']['test_ratings'] === 8, 'jumlah TEST sesuai');
check(count($out['method_metrics']) === 4, 'empat metode tersedia');
check($out['method_metrics']['cbf']['mae'] === null, 'MAE tidak salah ditampilkan untuk CBF');
check($out['method_metrics']['hybrid']['rmse'] === null, 'RMSE tidak salah ditampilkan untuk Hybrid');
check($out['method_metrics']['popularity']['mae'] === null, 'MAE tidak dihitung untuk popularity');
check($out === OfflineResearchEvaluator::evaluate($split['train'], $split['test'], $vector, $config, 5, 8), 'evaluasi deterministik');
check($out['method_metrics']['hybrid']['precision_at_k'] === null ||
    ($out['method_metrics']['hybrid']['precision_at_k'] >= 0 && $out['method_metrics']['hybrid']['precision_at_k'] <= 1), 'precision valid');

// Mengubah label TEST tidak mengubah fitur (model tidak diberi TEST). Periksa kebocoran eksplisit.
$leaked = $split['test'][0];
$badTrain = $split['train'];
$badTrain[] = $leaked;
try {
    OfflineResearchEvaluator::evaluate($badTrain, $split['test'], $vector, $config, 5, 8);
    check(false, 'pasangan TRAIN/TEST duplikat harus ditolak');
} catch (InvalidArgumentException $e) {
    check(str_contains($e->getMessage(), 'Kebocoran data'), 'pesan kebocoran jelas');
}

// Vektor metadata independen dari rating.
$items = [];
for ($i = 1; $i <= 3; $i++) {
    $items[] = (object) [
        'id' => $i, 'synopsis' => 'Petualangan luar biasa di negeri fantastis petualangan',
        'genres' => [(object) ['slug' => ($i % 2 === 0 ? 'action' : 'drama')]],
        'themes' => [], 'studios' => [],
    ];
}
$tfidf = ResearchContentVectors::fromCatalog($items);
check(count($tfidf) === 3, 'vektor dibuat dari tiga anime');
check(isset($tfidf[1]['genre:drama']), 'genre TF-IDF tersedia');

echo "OK: split 42/8, 4 metode, determinisme, anti-leakage, metrik MAE/RMSE, TF-IDF.\n";
