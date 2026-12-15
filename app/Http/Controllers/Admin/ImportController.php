<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
class ImportController extends Controller {
    public function index(): Response { return Inertia::render('admin/import',[
        'batches'=>DB::table('anime_import_batches')->orderByDesc('created_at')->limit(10)->get(),
    ]); }
    public function store(Request $request): RedirectResponse {
        $request->validate(['file'=>'required|file|mimes:csv,txt|max:5120']);
        $file=$request->file('file');
        $handle=fopen($file->getRealPath(),'r');
        if(!$handle) return back()->withErrors(['file'=>'Gagal membaca berkas CSV.']);
        $header=fgetcsv($handle,0,',');
        $header=$header?array_map(fn($v)=>trim(mb_strtolower(ltrim($v,"\xEF\xBB\xBF"))),$header):[];
        if(!in_array('title_romaji',$header,true)) { fclose($handle); return back()->withErrors(['file'=>'Kolom title_romaji wajib tersedia.']); }
        $batch=DB::table('anime_import_batches')->insertGetId(['imported_by'=>$request->user()->id,
            'source'=>'csv','filename'=>basename($file->getClientOriginalName()),'status'=>'running','started_at'=>now(),'created_at'=>now()]);
        $inserted=0;$updated=0;$rejected=0;$total=0;$errors=[];
        while(($cells=fgetcsv($handle,0,','))!==false) {
            $total++;if($total>3000) {$errors[]='Batas maksimal 3.000 baris per file.';break;}
            if(count($cells)!==count($header)) {$rejected++;$errors[]="Baris {$total}: jumlah kolom tidak sesuai";continue;}
            $row=array_combine($header,$cells);
            $title=trim($row['title_romaji']??'');
            if($title==='' || mb_strlen($title)>255){$rejected++;$errors[]="Baris {$total}: judul tidak valid";continue;}
            try {
                DB::transaction(function()use($row,$title,&$inserted,&$updated){
                    $slug=Str::slug($title);
                    if(!$slug) throw new \InvalidArgumentException('Slug tidak valid');
                    $item=Anime::where('slug',$slug)->first();$exists=(bool)$item;
                    $audience=mb_strtoupper(trim($row['audience_rating']??'UNKNOWN'));
                    if(!in_array($audience,['GENERAL','TEEN','MATURE','UNKNOWN'],true)) $audience='UNKNOWN';
                    $adult=in_array(mb_strtolower((string)($row['is_adult']??'0')),['1','true','yes'],true);
                    $requestedPublish=in_array(mb_strtolower((string)($row['is_published']??'0')),['1','true','yes'],true);
                    $allowedPublish=$requestedPublish && !$adult && in_array($audience,['GENERAL','TEEN'],true);
                    $format=mb_strtoupper(trim($row['format']??'UNKNOWN'));
                    if(!in_array($format,['TV','MOVIE','OVA','ONA','SPECIAL','MUSIC','UNKNOWN'],true)) $format='UNKNOWN';
                    $cover=trim($row['cover_url']??'');
                    $cover=(filter_var($cover,FILTER_VALIDATE_URL) && str_starts_with($cover,'https://')) ? substr($cover,0,1024) : null;
                    $data=['source'=>'csv','title_romaji'=>$title,'title_english'=>mb_substr($row['title_english']??'',0,255)?:null,
                        'synopsis'=>mb_substr($row['synopsis']??'',0,10000)?:null,
                        'cover_url'=>$cover,'format'=>$format,
                        'season_year'=>is_numeric($row['season_year']??'') ? (int)$row['season_year'] : null,
                        'audience_rating'=>$audience,'is_adult'=>$adult,'is_published'=>$allowedPublish];
                    if($item) { $item->update($data);$updated++; }
                    else { $item=Anime::create(['slug'=>$slug]+$data);$inserted++; }
                    if(isset($row['genres'])) {
                        $genreIds=[];
                        foreach(array_slice(array_filter(array_map('trim',explode('|',$row['genres']))),0,12) as $name){
                            $genre=Genre::firstOrCreate(['slug'=>Str::slug($name)],['name'=>mb_substr($name,0,100),'is_active'=>true]);
                            $genreIds[]=$genre->id;
                        }
                        $item->genres()->sync($genreIds);
                    }
                });
            } catch(\Throwable $e) { $rejected++;if(count($errors)<20)$errors[]="Baris {$total}: gagal diimpor"; }
        }
        fclose($handle);
        DB::table('anime_import_batches')->where('id',$batch)->update([
            'status'=>$rejected||$errors?'partial':'completed','total_rows'=>$total,
            'inserted_rows'=>$inserted,'updated_rows'=>$updated,'rejected_rows'=>$rejected,
            'error_details_json'=>json_encode($errors),'completed_at'=>now(),
        ]);
        return redirect()->route('admin.import.index')->with('success',"Impor selesai. Baru: {$inserted}, diperbarui: {$updated}, ditolak: {$rejected}. Jalankan rebuild.");
    }
}
