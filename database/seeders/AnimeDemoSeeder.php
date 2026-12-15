<?php
namespace Database\Seeders;

use App\Models\Anime;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnimeDemoSeeder extends Seeder
{
    /** Data anime fiktif untuk menguji alur; bukan database anime nyata. */
    public function run(): void
    {
        $catalog=[
            ['Glass Meridian','Action|Sci-Fi|Drama',2024,'Dua peneliti muda menemukan peta langit yang mengubah rute kota terapung.'],
            ['Orbit in Bloom','Adventure|Fantasy',2025,'Seorang kartografer mengikuti bunga misterius menuju gugusan pulau yang hilang.'],
            ['Paper Lantern District','Mystery|Drama',2022,'Kumpulan surat tanpa alamat menuntun seorang penjaga arsip pada rahasia kampung lama.'],
            ['The Seventh Platform','Sci-Fi|Mystery',2025,'Kereta malam tiba pada peron yang tidak pernah muncul di peta stasiun.'],
            ['Aster and the Blue Sea','Adventure|Slice of Life',2021,'Dua saudara menjelajahi kota pesisir dan mengumpulkan cerita para nelayan.'],
            ['Chasing Halcyon','Sports|Drama',2023,'Tim lari sekolah berusaha membangun kepercayaan menjelang kompetisi terakhir.'],
            ['Clouds Over Ionia','Fantasy|Action',2026,'Desa pegunungan mempertahankan kebun awan dari badai aneh setiap musim.'],
            ['Midnight Archive','Mystery|Supernatural',2020,'Seorang relawan museum mendengar ingatan tersembunyi dari benda kuno.'],
            ['Letters from Tomorrow','Sci-Fi|Slice of Life',2026,'Kotak pos di sebuah kota kecil menerima surat dari masa depan.'],
            ['Quietly, the River','Drama|Slice of Life',2019,'Sekelompok sahabat memperbaiki perpustakaan kecil yang nyaris ditutup.'],
            ['Arcade of Stars','Comedy|Adventure',2024,'Empat sahabat menemukan konsol retro yang menyimpan teka-teki galaksi.'],
            ['The Orchard Keepers','Fantasy|Drama',2023,'Penjaga kebun warisan mempelajari bahasa tumbuhan untuk menyelamatkan desa.'],
        ];
        foreach($catalog as $index=>[$title,$genres,$year,$synopsis]) {
            $slug=Str::slug($title);
            $anime=Anime::firstOrCreate(['slug'=>$slug],[
                'source'=>'manual','title_romaji'=>$title,'synopsis'=>$synopsis,
                'format'=>$index%4===0?'MOVIE':'TV','season_year'=>$year,'audience_rating'=>'TEEN',
                'is_adult'=>false,'is_published'=>true,'published_at'=>now(),
            ]);
            $ids=[];
            foreach(explode('|',$genres) as $name) $ids[]=Genre::firstOrCreate(['slug'=>Str::slug($name)],['name'=>$name,'is_active'=>true])->id;
            $anime->genres()->sync($ids);
        }
        // Simulasi rating pengguna lain agar engine UBCF dapat diuji setelah user memberi >=3 rating.
        $vectors=[
            [9,8,4,7,8,5,9,3,8,6,8,9],
            [8,7,5,9,6,4,8,6,9,5,7,8],
            [4,5,9,8,4,7,3,9,7,9,5,6],
            [9,8,4,7,8,6,9,4,9,6,8,8],
        ];
        $all=collect($catalog)->map(fn($a)=>Anime::where('slug',Str::slug($a[0]))->firstOrFail())->values();
        foreach($vectors as $i=>$scores) {
            $username='demo-neighbor-'.($i+1);
            $user=User::firstOrCreate(['username'=>$username],[
                'name'=>'Demo Neighbor '.($i+1),'email'=>$username.'@example.test',
                'password'=>Str::random(32),'role'=>'user','is_active'=>true,
            ]);
            // Urutan rating berbeda untuk setiap user: holdout evaluator tidak identik.
            $offsets=[0,2,5,7];
            foreach(array_keys($scores) as $position) {
                $j=($position+$offsets[$i])%count($scores);
                $rating=$scores[$j];
                DB::table('user_ratings')->updateOrInsert(
                    ['user_id'=>$user->id,'anime_id'=>$all[$j]->id],
                    ['rating'=>$rating,'created_at'=>now(),'updated_at'=>now()]
                );
            }
        }
        foreach($all as $anime) {
            $summary=DB::table('user_ratings')->where('anime_id',$anime->id)->selectRaw('COUNT(*) as n,AVG(rating) as avg')->first();
            $anime->update(['community_rating_count'=>$summary->n,'community_rating'=>round($summary->avg,2)]);
        }
    }
}
