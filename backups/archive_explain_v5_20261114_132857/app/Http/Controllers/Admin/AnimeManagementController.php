<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
class AnimeManagementController extends Controller {
    public function index(Request $request): Response {
        $data=$request->validate(['q'=>'nullable|string|max:100']);
        $query=Anime::with('genres')->orderByDesc('created_at');
        if(!empty($data['q'])) $query->where('title_romaji','like','%'.$data['q'].'%');
        return Inertia::render('admin/anime/index',['anime'=>$query->paginate(20)->withQueryString(),'filters'=>$data]);
    }
    public function create(): Response { return $this->form(null); }
    public function edit(Anime $anime): Response { return $this->form($anime); }
    private function form(?Anime $anime): Response {
        if($anime) $anime->load('genres');
        return Inertia::render('admin/anime/form',['anime'=>$anime,
            'genres'=>Genre::where('is_active',true)->orderBy('name')->get(['id','name'])]);
    }
    public function store(Request $request): RedirectResponse {
        $data=$this->validated($request);
        $anime=DB::transaction(function()use($request,$data) {
            $genres=$data['genre_ids']??[];unset($data['genre_ids']);
            $data['slug']=Str::slug($data['title_romaji']).'-'.Str::lower(Str::random(5));
            $data['source']='manual';$data['is_adult']=$data['is_adult']??false;
            $data['is_published']=$data['is_published']??false;
            $item=Anime::create($data);$item->genres()->sync($genres);
            $this->audit($request,'anime.create',$item->id);return $item;
        });
        return redirect()->route('admin.anime.edit',$anime)->with('success','Anime berhasil ditambahkan.');
    }
    public function update(Request $request,Anime $anime): RedirectResponse {
        $data=$this->validated($request);
        DB::transaction(function()use($request,$data,$anime) {
            $genres=$data['genre_ids']??[];unset($data['genre_ids']);
            $data['is_published']=$data['is_published']??false;
            $data['is_adult']=$data['is_adult']??false;
            $anime->update($data);$anime->genres()->sync($genres);
            $this->audit($request,'anime.update',$anime->id);
        });
        return back()->with('success','Anime berhasil diperbarui. Jalankan rebuild rekomendasi.');
    }
    public function destroy(Request $request,Anime $anime): RedirectResponse {
        $this->audit($request,'anime.delete',$anime->id);$anime->delete();
        return redirect()->route('admin.anime.index')->with('success','Anime diarsipkan.');
    }
    private function validated(Request $request): array {
        return $request->validate([
            'title_romaji'=>'required|string|max:255','title_english'=>'nullable|string|max:255',
            'synopsis'=>'nullable|string|max:10000','cover_url'=>'nullable|url|starts_with:https://|max:1024',
            'banner_url'=>'nullable|url|starts_with:https://|max:1024',
            'format'=>['required',Rule::in(['TV','MOVIE','OVA','ONA','SPECIAL','MUSIC','UNKNOWN'])],
            'season_year'=>'nullable|integer|between:1950,2100','episodes'=>'nullable|integer|between:1,9999',
            'audience_rating'=>['required',Rule::in(['GENERAL','TEEN','MATURE','UNKNOWN'])],
            'is_adult'=>'boolean','is_published'=>'boolean','genre_ids'=>'array|max:12',
            'genre_ids.*'=>'integer|distinct|exists:genres,id',
        ]);
    }
    private function audit(Request $request,string $action,int $id): void {
        DB::table('admin_audit_logs')->insert(['admin_user_id'=>$request->user()->id,
            'action'=>$action,'entity_type'=>'anime','entity_id'=>$id,'created_at'=>now()]);
    }
}
