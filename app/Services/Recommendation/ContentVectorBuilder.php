<?php
namespace App\Services\Recommendation;

use App\Models\Anime;
use Illuminate\Support\Facades\DB;

final class ContentVectorBuilder
{
    public const VERSION = 'hybrid-v1';

    public function rebuild(): int
    {
        $anime = Anime::publicVisible()->with(['genres','themes','studios'])->get();
        $documents=[]; $df=[]; $N=$anime->count();
        foreach ($anime as $item) {
            $terms=[];
            foreach ($item->genres as $genre) $terms['genre:'.$genre->slug] = 3.0;
            foreach ($item->themes as $theme) $terms['theme:'.$theme->slug] = 2.0;
            foreach ($item->studios as $studio) $terms['studio:'.$studio->slug] = 0.8;
            $synopsis = mb_strtolower(strip_tags((string)$item->synopsis));
            $tokens = preg_split('/[^\pL\pN]+/u', $synopsis, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $stop = ['dengan','yang','untuk','para','adalah','akan','dari','dalam','oleh','pada','this','that','with','from','they','their','about','into','and','the'];
            foreach (array_slice($tokens, 0, 160) as $token) {
                if (mb_strlen($token) < 4 || in_array($token,$stop,true)) continue;
                $key='syn:'.$token;
                $terms[$key] = min(1.2, ($terms[$key]??0) + 0.20);
            }
            $documents[$item->id]=$terms;
            foreach (array_keys($terms) as $term) $df[$term]=($df[$term]??0)+1;
        }
        $rows=[];
        foreach ($documents as $id=>$terms) {
            $vector=[];
            foreach ($terms as $term=>$tf) {
                // IDF yang sama dengan contoh perhitungan makalah.
                $idf=log(($N+1) / (($df[$term]??0)+1));
                $weight=(float)$tf * $idf;
                if ($weight>0) $vector[$term]=round($weight,8);
            }
            $rows[]=['anime_id'=>$id,'model_version'=>self::VERSION,
                'features_json'=>json_encode($vector,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                'calculated_at'=>now()];
        }
        DB::transaction(function() use ($rows) {
            DB::table('anime_feature_vectors')->where('model_version',self::VERSION)->delete();
            foreach (array_chunk($rows,200) as $chunk) DB::table('anime_feature_vectors')->insert($chunk);
        });
        return count($rows);
    }

    public function vectors(): array
    {
        return DB::table('anime_feature_vectors')->where('model_version',self::VERSION)
            ->get(['anime_id','features_json'])->mapWithKeys(function ($row) {
                $features = is_array($row->features_json) ? $row->features_json : json_decode($row->features_json,true);
                return [$row->anime_id => $features ?: []];
            })->all();
    }

    /** Cache persamaan anime untuk inspeksi admin; tidak wajib untuk pemeringkatan. */
    public function rebuildSimilarities(int $maxAnime=400): int
    {
        $vectors = $this->vectors();
        DB::table('anime_similarities')->where('model_version',self::VERSION)->delete();
        if (count($vectors)>$maxAnime) return 0; // cegah pekerjaan kuadratik di request/worker
        $rows=[];
        foreach ($vectors as $id=>$a) {
            $scores=[];
            foreach ($vectors as $otherId=>$b) {
                if ($id===$otherId) continue;
                $score=Math::cosine($a,$b);
                if ($score>0) $scores[$otherId]=$score;
            }
            arsort($scores);
            foreach (array_slice($scores,0,10,true) as $otherId=>$score) {
                $rows[]=['anime_id'=>$id,'similar_anime_id'=>$otherId,'model_version'=>self::VERSION,
                    'similarity'=>round($score,6),'calculated_at'=>now()];
            }
        }
        foreach (array_chunk($rows,200) as $chunk) DB::table('anime_similarities')->insert($chunk);
        return count($rows);
    }
}
