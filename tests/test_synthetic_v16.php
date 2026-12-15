<?php
declare(strict_types=1);
use App\Services\Research\SyntheticDatasetV16;
use App\Services\Research\RatingHoldoutSplitter;
use App\Services\Research\OfflineResearchEvaluator;
$root = dirname(__DIR__);
foreach (['Recommendation/Math','Research/RatingHoldoutSplitter','Research/OfflineResearchEvaluator','Research/SyntheticDatasetV16'] as $file) require_once "$root/app/Services/$file.php";
function check16(bool $ok,string $message): void {if (!$ok) throw new RuntimeException($message); echo "PASS $message\n";}
$genres = ['action','fantasy','comedy','romance','sports','drama'];
$catalog=[]; $vectors=[];
for ($i=1;$i<=46;$i++) {
    $g=$genres[$i%6]; $h=$genres[($i+1)%6];
    $catalog[]=['id'=>$i,'title'=>"Fixture $i",'genres'=>[$g,$h]];
    $vectors[$i]=["genre:$g"=>1.0,"genre:$h"=>.5,"syn:$i"=>.25];
}
$data=SyntheticDatasetV16::generate($catalog,30,20,'2026');
check16(count($data['rows'])===600,'600 synthetic ratings');
check16($data['summary']['covered_items']===46 && min($data['item_counts'])>=1,'all 46 items covered');
$pairs=[];$counts=[];
foreach ($data['rows'] as $r) {if ($r['rating']<1 || $r['rating']>10) throw new RuntimeException('rating range'); $key=$r['user_id'].':'.$r['anime_id']; if(isset($pairs[$key])) throw new RuntimeException('duplicate pair'); $pairs[$key]=true; $counts[$r['user_id']]=($counts[$r['user_id']]??0)+1;}
check16(count($counts)===30 && min($counts)===20 && max($counts)===20,'30 users, 20 unique ratings each, valid range');
check16($data===SyntheticDatasetV16::generate($catalog,30,20,'2026'),'same seed deterministic');
check16($data['rows']!==SyntheticDatasetV16::generate($catalog,30,20,'2027')['rows'],'different seed changes sample');
try {SyntheticDatasetV16::generate($catalog,5,5,'2026'); throw new RuntimeException('invalid accepted');} catch (InvalidArgumentException $e) {echo "PASS rejects insufficient slots\n";}
try {SyntheticDatasetV16::generate($catalog,30,46,'2026'); throw new RuntimeException('invalid accepted');} catch (InvalidArgumentException $e) {echo "PASS rejects full matrices\n";}
$split=RatingHoldoutSplitter::split($data['rows'],'2026',.2,5,3,1);
check16(count($split['train'])===480 && count($split['test'])===120,'480 TRAIN / 120 TEST fixture');
$result=OfflineResearchEvaluator::evaluate($split['train'],$split['test'],$vectors,[],10,8);
check16(count($result['method_metrics'])===4,'v8C evaluates all four methods');
check16($result['summary']['test_users']===30,'evaluation has 30 TEST users');
check16($result['method_metrics']['cbf']['mae']===null && $result['method_metrics']['hybrid']['rmse']===null,'no invalid MAE/RMSE for ranking scores');
echo "Fixture only. No real database or Laravel HTTP accessed.\n";
