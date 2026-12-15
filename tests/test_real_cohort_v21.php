<?php

declare(strict_types=1);

require dirname(__DIR__).'/app/Services/Research/RealCohortV21.php';
require dirname(__DIR__).'/app/Services/Research/RatingHoldoutSplitter.php';
require dirname(__DIR__).'/app/Services/Recommendation/Math.php';
require dirname(__DIR__).'/app/Services/Research/OfflineResearchEvaluator.php';

use App\Services\Research\RealCohortV21;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\OfflineResearchEvaluator;

function ok(bool $pass,string $name):void {if(!$pass)throw new RuntimeException('FAIL '.$name);echo "PASS $name\n";}
$rows=[];$catalog=range(1,12);$vectors=[];
foreach($catalog as $item) $vectors[$item]=['genre:'.($item%3)=>1.,'unique:'.$item=>.75];
for($user=1;$user<=6;$user++)for($a=1;$a<=12;$a++)if(($user+$a)%3!==0){
    $rows[]=['user_id'=>$user,'anime_id'=>$a,'rating'=>1+(($user*3+$a)%10)];
}
$s=RealCohortV21::inspect($rows,$catalog);
ok($s['users_with_ratings']===6 && $s['catalog_items']===12 && $s['rating_count']===48,'aggregated cohort counts');
ok(!isset($s['user_ids']) && !isset($s['rows']) && !isset($s['email']),'no row-level identifiers in aggregate summary');
ok(array_sum($s['rating_histogram'])===48,'rating distribution accounts for all rows');
RealCohortV21::validateSelection([1,2],[1,2,3]);ok(true,'verified selection accepted');
try{RealCohortV21::validateSelection([1,4],[1,2,3]);throw new RuntimeException('Missing rejection');}catch(InvalidArgumentException){ok(true,'unknown selection rejected');}
try{RealCohortV21::inspect(array_merge($rows,[$rows[0]]),$catalog);throw new RuntimeException('Missing duplicate rejection');}catch(InvalidArgumentException){ok(true,'duplicate pairs rejected');}
$split=RatingHoldoutSplitter::split($rows,'2026',.20,5,3,1);
ok(count($split['train'])+count($split['test'])===48 && count($split['test'])>0,'TRAIN/TEST split preserved');
$eval=OfflineResearchEvaluator::evaluate($split['train'],$split['test'],$vectors,[],10,8);
ok(count($eval['method_metrics'])===4 && !empty($eval['summary']),'four offline methods evaluated');
ok(isset($eval['method_metrics']['hybrid']['ndcg_at_k']),'hybrid NDCG field available');
echo "Fixture-only: no live database or Laravel routes accessed.\n";
