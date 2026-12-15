<?php
namespace App\Services\Recommendation;

use App\Models\Anime;
use Illuminate\Support\Facades\DB;

/** Evaluasi offline: held-out chronologically; similarity dihitung dari train ONLY. */
final class EvaluationService
{
    public function __construct(private HybridRecommender $engine, private ContentVectorBuilder $content) {}

    public function run(?int $initiatorId=null): int
    {
        $config=$this->engine->config();
        $runId=DB::table('model_runs')->insertGetId([
            'model_version'=>ContentVectorBuilder::VERSION,'run_type'=>'evaluation','status'=>'running',
            'initiated_by'=>$initiatorId,'configuration_json'=>json_encode(['split'=>'leave_last_two_per_user','min_train_ratings'=>3,'relevance_threshold'=>8,'top_k'=>10]),
            'started_at'=>now(),'created_at'=>now(),
        ]);
        try {
            $data=$this->evaluate($config);
            foreach($data['metrics'] as $strategy=>$metrics) {
                DB::table('model_evaluations')->insert([
                    'model_run_id'=>$runId,'strategy'=>$strategy,'data_split'=>'leave_last_two_per_user',
                    'sample_users'=>$data['users'],'sample_ratings'=>$data['heldout'],
                    'metrics_json'=>json_encode($metrics,JSON_THROW_ON_ERROR),'evaluated_at'=>now(),
                ]);
            }
            DB::table('model_runs')->where('id',$runId)->update([
                'status'=>'completed','summary_json'=>json_encode(['users'=>$data['users'],'heldout'=>$data['heldout']]),'completed_at'=>now(),
            ]);
        } catch(\Throwable $e) {
            DB::table('model_runs')->where('id',$runId)->update(['status'=>'failed','error_message'=>substr($e->getMessage(),0,2000),'completed_at'=>now()]);
            throw $e;
        }
        return $runId;
    }

    private function evaluate(array $config): array
    {
        $vectors=$this->content->vectors();
        if(!$vectors){$this->content->rebuild();$vectors=$this->content->vectors();}
        $catalog=Anime::publicVisible()->with('genres')->get()->keyBy('id');
        $rows=DB::table('user_ratings as r')->join('users as u','u.id','=','r.user_id')
            ->where('u.role','user')->where('u.is_active',true)
            ->whereIn('r.anime_id',$catalog->keys())
            ->orderBy('r.created_at')->orderBy('r.id')->get(['r.user_id','r.anime_id','r.rating']);
        $grouped=[];
        foreach($rows as $row)$grouped[$row->user_id][]=$row;
        $train=[];$test=[];
        foreach($grouped as $userId=>$ratings) {
            if(count($ratings)<5) continue; // butuh >=3 train dan 2 test
            $trainRows=array_slice($ratings,0,-2);$testRows=array_slice($ratings,-2);
            foreach($trainRows as $row) $train[$userId][$row->anime_id]=(float)$row->rating;
            foreach($testRows as $row) $test[$userId][$row->anime_id]=(float)$row->rating;
        }
        if(count($test)<2) throw new \RuntimeException('Evaluasi membutuhkan minimal dua user dengan sedikitnya lima rating per user.');
        $stats=[];
        foreach(['ubcf','cbf','hybrid','popularity'] as $m) $stats[$m]=['precision'=>[],'recall'=>[],'ndcg'=>[],'covered'=>[],'errors'=>[]];
        // Popularity baseline dihitung dari TRAIN saja untuk menghindari leakage.
        $trainStats=[];
        foreach($train as $userRatings)foreach($userRatings as $animeId=>$rating){
            $trainStats[$animeId]['sum']=($trainStats[$animeId]['sum']??0)+$rating;
            $trainStats[$animeId]['count']=($trainStats[$animeId]['count']??0)+1;
        }
        $threshold=8;$k=10;
        foreach($test as $userId=>$heldOut) {
            $mine=$train[$userId];$myMean=array_sum($mine)/count($mine);
            $neighbors=[];
            foreach($train as $peerId=>$peer) {
                if($peerId===$userId) continue;
                $corr=Math::pearson($mine,$peer,(int)$config['min_common_ratings']);
                if(!$corr)continue;
                $s=$corr['similarity']*$corr['common']/($corr['common']+(float)$config['shrinkage_lambda']);
                if($s>0)$neighbors[$peerId]=$s;
            }
            arsort($neighbors);$neighbors=array_slice($neighbors,0,(int)$config['neighbors_k'],true);
            $prefs=DB::table('user_genre_preferences')->join('genres','genres.id','=','user_genre_preferences.genre_id')
                ->where('user_id',$userId)->get(['genres.slug','user_genre_preferences.preference_weight']);
            $profile=[];$weightSum=0.0;
            foreach($mine as $animeId=>$rating)if($rating>=7 && isset($vectors[$animeId])){
                $w=$rating-6;$weightSum+=$w;
                foreach($vectors[$animeId] as $term=>$v)$profile[$term]=($profile[$term]??0)+$w*(float)$v;
            }
            if($weightSum>0)foreach($profile as $term=>$v)$profile[$term]=$v/$weightSum;
            foreach($prefs as $pref)$profile['genre:'.$pref->slug]=($profile['genre:'.$pref->slug]??0)+0.8*(float)$pref->preference_weight;
            $ranks=['ubcf'=>[],'cbf'=>[],'hybrid'=>[],'popularity'=>[]];
            foreach($catalog as $animeId=>$item) {
                if(isset($mine[$animeId]))continue;
                $cb=$profile?Math::cosine($profile,$vectors[$animeId]??[]):null;
                $num=0.0;$den=0.0;$support=0;
                foreach($neighbors as $peerId=>$sim) {
                    if(!isset($train[$peerId][$animeId]))continue;
                    $mean=array_sum($train[$peerId])/count($train[$peerId]);
                    $num+=$sim*($train[$peerId][$animeId]-$mean);$den+=abs($sim);$support++;
                }
                $pred=$den>0?Math::clamp($myMean+$num/$den,1.0,10.0):null;
                $cf=$pred===null?null:($pred-1)/9;
                if($pred!==null && isset($heldOut[$animeId]))$stats['ubcf']['errors'][]=$pred-$heldOut[$animeId];
                $weight=($cf!==null && $cb!==null)
                    ?(float)$config['base_cf_weight']*min(1,count($mine)/max(1,(int)$config['minimum_ratings_for_full_cf']))
                        *min(1,$support/max(1,(int)$config['minimum_neighbors_for_full_cf']))
                    :($cf!==null?1.0:0.0);
                $popCount=$trainStats[$animeId]['count']??0;
                $popMean=$popCount ? $trainStats[$animeId]['sum']/$popCount : ($item->external_score ?: 5.0);
                $pop=Math::clamp(0.75*($popMean/10)+0.25*min(1,log(1+$popCount)/log(101)));
                $ranks['ubcf'][$animeId]=$cf??0.0;
                $ranks['cbf'][$animeId]=$cb??0.0;
                $ranks['hybrid'][$animeId]=($cf===null && $cb===null) ? $pop : $weight*($cf??0)+(1-$weight)*($cb??0);
                $ranks['popularity'][$animeId]=$pop;
            }
            $relevant=array_keys(array_filter($heldOut,fn($v)=>$v>=$threshold));
            foreach($ranks as $method=>$scores) {
                arsort($scores);$top=array_slice(array_keys($scores),0,$k);
                $hits=array_intersect($top,$relevant);
                $dcg=0.0;
                foreach($top as $rank=>$id)if(in_array($id,$relevant))$dcg+=1/log($rank+2,2);
                $idcg=0.0;
                for($j=0;$j<min($k,count($relevant));$j++)$idcg+=1/log($j+2,2);
                $stats[$method]['precision'][]=count($hits)/$k;
                $stats[$method]['recall'][]=count($relevant)?count($hits)/count($relevant):0.0;
                $stats[$method]['ndcg'][]=$idcg>0?$dcg/$idcg:0.0;
                foreach($top as $id)$stats[$method]['covered'][$id]=true;
            }
        }
        $metrics=[];
        foreach($stats as $method=>$s) {
            $mean=fn($vals)=>count($vals)?array_sum($vals)/count($vals):null;
            $errors=$s['errors'];
            $metrics[$method]=[
                'precision_at_10'=>round($mean($s['precision'])??0,6),
                'recall_at_10'=>round($mean($s['recall'])??0,6),
                'ndcg_at_10'=>round($mean($s['ndcg'])??0,6),
                'coverage'=>count($catalog)?round(count($s['covered'])/count($catalog),6):0,
                'mae'=>$method==='ubcf' && $errors ? round($mean(array_map('abs',$errors)),6):null,
                'rmse'=>$method==='ubcf' && $errors ? round(sqrt($mean(array_map(fn($e)=>$e*$e,$errors))),6):null,
                'scored_rating_samples'=>$method==='ubcf'?count($errors):null,
                'note'=>'Relevan jika rating aktual >=8; UBCF dan popularitas dibangun hanya dari train. '
                    .'Dataset simulasi adalah smoke test, bukan bukti keunggulan algoritma.',
            ];
        }
        return ['users'=>count($test),'heldout'=>array_sum(array_map('count',$test)),'metrics'=>$metrics];
    }
}
