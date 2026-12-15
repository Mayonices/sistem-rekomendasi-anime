<?php
namespace App\Services\Recommendation;

use App\Models\Anime;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class HybridRecommender
{
    public function __construct(private ContentVectorBuilder $content) {}

    public function config(): array
    {
        $raw=DB::table('site_settings')->where('setting_key','recommendation_config')->value('setting_value');
        $settings=is_string($raw) ? json_decode($raw,true) : ($raw ?: []);
        return array_merge([
            'neighbors_k'=>20,'min_common_ratings'=>3,'shrinkage_lambda'=>10,
            'base_cf_weight'=>0.6,'minimum_ratings_for_full_cf'=>10,
            'minimum_neighbors_for_full_cf'=>5,'top_n'=>20,
        ], is_array($settings)?$settings:[]);
    }

    public function generateForUser(User $user, ?int $runId=null): array
    {
        if (!$user->is_active || $user->role !== 'user') return [];
        $config=$this->config();
        $vectors=$this->content->vectors();
        if (!$vectors) { $this->content->rebuild(); $vectors=$this->content->vectors(); }
        $ratingRows=DB::table('user_ratings as r')->join('users as u','u.id','=','r.user_id')
            ->join('anime as a','a.id','=','r.anime_id')
            ->where('u.role','user')->where('u.is_active',true)
            ->where('a.is_published',true)->where('a.is_adult',false)->whereIn('a.audience_rating',['GENERAL','TEEN'])->whereNull('a.deleted_at')
            ->get(['r.user_id','r.anime_id','r.rating']);
        $ratings=[];
        foreach ($ratingRows as $row) $ratings[$row->user_id][$row->anime_id]=(float)$row->rating;
        $mine=$ratings[$user->id]??[];
        $myAverage=$mine ? array_sum($mine)/count($mine) : 6.0;
        $neighbors=[];
        foreach ($ratings as $peerId=>$peerRatings) {
            if ((int)$peerId === (int)$user->id) continue;
            $pearson=Math::pearson($mine,$peerRatings,(int)$config['min_common_ratings']);
            if (!$pearson) continue;
            $s=$pearson['similarity'] * $pearson['common']/($pearson['common']+(float)$config['shrinkage_lambda']);
            $a=min($user->id,$peerId); $b=max($user->id,$peerId);
            DB::table('user_similarities')->updateOrInsert(
                ['user_a_id'=>$a,'user_b_id'=>$b,'model_version'=>ContentVectorBuilder::VERSION],
                ['similarity'=>round($s,6),'common_ratings'=>$pearson['common'],'calculated_at'=>now()]
            );
            if ($s>0) $neighbors[$peerId]=$s;
        }
        arsort($neighbors);
        $neighbors=array_slice($neighbors,0,(int)$config['neighbors_k'],true);
        $profile=$this->profile($user,$mine,$vectors);
        $excluded=DB::table('user_anime_feedback')->where('user_id',$user->id)->pluck('anime_id')->all();
        $candidates=Anime::publicVisible()->with('genres')->get();
        $out=[];
        foreach ($candidates as $candidate) {
            if (isset($mine[$candidate->id]) || in_array($candidate->id,$excluded)) continue;
            $cb=$profile ? Math::cosine($profile,$vectors[$candidate->id]??[]) : null;
            $num=0.0; $den=0.0; $support=0;
            foreach ($neighbors as $peerId=>$sim) {
                if (!isset($ratings[$peerId][$candidate->id])) continue;
                $peerAverage=array_sum($ratings[$peerId])/count($ratings[$peerId]);
                $num += $sim*($ratings[$peerId][$candidate->id]-$peerAverage);
                $den += abs($sim); $support++;
            }
            $predicted=($den>0) ? Math::clamp($myAverage+$num/$den,1.0,10.0) : null;
            $cf=$predicted===null ? null : ($predicted-1)/9;
            $weight=($cf!==null && $cb!==null)
                ? (float)$config['base_cf_weight']
                  * min(1.0,count($mine)/max(1,(int)$config['minimum_ratings_for_full_cf']))
                  * min(1.0,$support/max(1,(int)$config['minimum_neighbors_for_full_cf']))
                : ($cf!==null ? 1.0 : 0.0);
            if ($cf===null && $cb===null) {
                $score=$this->popularity($candidate); $source='popular'; $weight=0.0;
            } else {
                $score=$weight*($cf??0)+(1-$weight)*($cb??0);
                $source=$cf!==null && $cb!==null ? 'hybrid' : ($cf!==null?'collaborative':'content');
            }
            $sharedGenre=$candidate->genres->filter(fn($g)=>isset($profile['genre:'.$g->slug]))->pluck('name')->values()->all();
            $out[]=[
                'user_id'=>$user->id,'anime_id'=>$candidate->id,'model_run_id'=>$runId,
                'recommendation_source'=>$source,'cf_score'=>$cf===null?null:round($cf,6),
                'cb_score'=>$cb===null?null:round($cb,6),'cf_weight'=>round($weight,4),
                'final_score'=>round(Math::clamp($score),6),
                'reason_json'=>json_encode(['matched_genres'=>$sharedGenre,'neighbor_support'=>$support,
                    'predicted_rating'=>$predicted===null?null:round($predicted,2)],JSON_THROW_ON_ERROR),
                'generated_at'=>now(),
            ];
        }
        usort($out,fn($a,$b)=>($b['final_score']<=>$a['final_score']) ?: ($a['anime_id']<=>$b['anime_id']));
        $out=array_slice($out,0,(int)$config['top_n']);
        foreach ($out as $index=>&$row) $row['rank_position']=$index+1;
        unset($row);
        DB::transaction(function() use($user,$out) {
            DB::table('recommendations')->where('user_id',$user->id)->delete();
            if ($out) DB::table('recommendations')->insert($out);
        });
        return $out;
    }

    private function profile(User $user, array $mine, array $vectors): array
    {
        $profile=[]; $weightSum=0.0;
        foreach ($mine as $animeId=>$rating) {
            if ($rating<7 || !isset($vectors[$animeId])) continue;
            $w=max(0.0,$rating-6);
            foreach ($vectors[$animeId] as $term=>$v) $profile[$term]=($profile[$term]??0)+$w*(float)$v;
            $weightSum+=$w;
        }
        if ($weightSum>0) foreach ($profile as $term=>$v) $profile[$term]=$v/$weightSum;
        $prefs=DB::table('user_genre_preferences')->join('genres','genres.id','=','user_genre_preferences.genre_id')
            ->where('user_id',$user->id)->get(['genres.slug','user_genre_preferences.preference_weight']);
        foreach ($prefs as $pref) {
            $key='genre:'.$pref->slug;
            $profile[$key]=($profile[$key]??0)+(float)$pref->preference_weight*0.8;
        }
        return $profile;
    }

    private function popularity(Anime $anime): float
    {
        $rating=($anime->community_rating ?: $anime->external_score ?: 5.0)/10;
        $confidence=min(1.0, log(1+$anime->community_rating_count)/log(101));
        return Math::clamp(0.75*$rating+0.25*$confidence);
    }

    public function rebuildAll(?int $initiatorId=null): int
    {
        $runId=DB::table('model_runs')->insertGetId([
            'model_version'=>ContentVectorBuilder::VERSION,'run_type'=>'generate_recommendations',
            'status'=>'running','initiated_by'=>$initiatorId,
            'configuration_json'=>json_encode($this->config(),JSON_THROW_ON_ERROR),'started_at'=>now(),'created_at'=>now(),
        ]);
        try {
            $countVectors=$this->content->rebuild();
            $countSimilar=$this->content->rebuildSimilarities();
            DB::table('user_similarities')->where('model_version',ContentVectorBuilder::VERSION)->delete();
            $users=0; $recs=0;
            User::where('role','user')->where('is_active',true)->chunkById(100,function($chunk)use(&$users,&$recs,$runId) {
                foreach ($chunk as $user) { $recs+=count($this->generateForUser($user,$runId)); $users++; }
            });
            DB::table('model_runs')->where('id',$runId)->update([
                'status'=>'completed','summary_json'=>json_encode(['vectors'=>$countVectors,'anime_similarities'=>$countSimilar,'users'=>$users,'recommendations'=>$recs]),'completed_at'=>now(),
            ]);
        } catch (\Throwable $e) {
            DB::table('model_runs')->where('id',$runId)->update(['status'=>'failed','error_message'=>substr($e->getMessage(),0,2000),'completed_at'=>now()]);
            throw $e;
        }
        return $runId;
    }
}
