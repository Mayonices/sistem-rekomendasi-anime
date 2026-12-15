import React,{FormEvent} from 'react';import {Link,useForm} from '@inertiajs/react';import Shell from '@/components/atlas/shell';import AdminNav from '@/components/atlas/admin-nav';import type {Anime,Genre} from '@/components/atlas/types';
export default function AnimeForm({anime,genres}:{anime:(Anime&{genre_ids?:number[]})|null;genres:Genre[]}){
    const editing=!!anime;
    const {data,setData,post,put,processing,errors}=useForm({
        title_romaji:anime?.title_romaji||'',title_english:anime?.title_english||'',synopsis:anime?.synopsis||'',
        cover_url:anime?.cover_url||'',banner_url:anime?.banner_url||'',format:anime?.format||'TV',
        season_year:anime?.season_year||'',episodes:anime?.episodes||'',audience_rating:anime?.audience_rating||'TEEN',
        is_adult:!!anime?.is_adult,is_published:!!anime?.is_published,genre_ids:(anime?.genres||[]).map(g=>g.id),
    });
    const submit=(e:FormEvent)=>{e.preventDefault();if(editing)put(`/admin/anime/${anime.slug}`);else post('/admin/anime');};
    const toggle=(id:number)=>setData('genre_ids',data.genre_ids.includes(id)?data.genre_ids.filter(x=>x!==id):[...data.genre_ids,id]);
    return <Shell title={editing?'Edit anime':'Tambah anime'} mode="admin"><div className="atlas-container page-space"><p className="eyebrow">ADMIN / EDITOR</p><div className="page-title-row"><h1>{editing?'Edit':'Add'} <em>anime.</em></h1><Link href="/admin/anime" className="text-link">← Kembali</Link></div><AdminNav/>
        <form className="editor-layout" onSubmit={submit}><section className="panel"><h2>Informasi utama</h2><label className="field">Judul Romaji *<input value={data.title_romaji} onChange={e=>setData('title_romaji',e.target.value)}/>{errors.title_romaji&&<small className="error">{errors.title_romaji}</small>}</label>
        <label className="field">Judul Inggris<input value={data.title_english} onChange={e=>setData('title_english',e.target.value)}/></label>
        <label className="field">Sinopsis<textarea rows={7} value={data.synopsis} onChange={e=>setData('synopsis',e.target.value)}/></label>
        <div className="two-fields"><label className="field">Cover URL (https)<input value={data.cover_url} onChange={e=>setData('cover_url',e.target.value)}/></label><label className="field">Banner URL (https)<input value={data.banner_url} onChange={e=>setData('banner_url',e.target.value)}/></label></div>
        <div className="three-fields"><label className="field">Format<select value={data.format} onChange={e=>setData('format',e.target.value)}>{['TV','MOVIE','OVA','ONA','SPECIAL','MUSIC','UNKNOWN'].map(v=><option key={v}>{v}</option>)}</select></label><label className="field">Tahun<input type="number" min="1950" max="2100" value={data.season_year} onChange={e=>setData('season_year',e.target.value?Number(e.target.value):'')}/></label><label className="field">Episode<input type="number" min="1" value={data.episodes} onChange={e=>setData('episodes',e.target.value?Number(e.target.value):'')}/></label></div>
        </section><section className="panel"><h2>Publikasi & kategori</h2><label className="field">Rating usia<select value={data.audience_rating} onChange={e=>setData('audience_rating',e.target.value)}><option value="GENERAL">General</option><option value="TEEN">Teen</option><option value="MATURE">Mature</option><option value="UNKNOWN">Unknown</option></select></label>
        <label className="check-line"><input type="checkbox" checked={data.is_adult} onChange={e=>setData('is_adult',e.target.checked)}/> Tandai konten dewasa</label>
        <label className="check-line"><input type="checkbox" checked={data.is_published} onChange={e=>setData('is_published',e.target.checked)}/> Publikasikan</label>
        <p className="muted">Halaman publik selalu mengecualikan konten dewasa serta rating MATURE / UNKNOWN walaupun statusnya Published.</p>
        <p className="field-heading">Genre</p><div className="genre-selector">{genres.map(g=><button type="button" key={g.id} onClick={()=>toggle(g.id)} className={`genre-choice ${data.genre_ids.includes(g.id)?'selected':''}`}>{g.name}</button>)}</div>
        <div className="editor-actions"><button type="submit" className="atlas-button" disabled={processing}>{processing?'Menyimpan...':'Simpan anime ↗'}</button></div>
        {Object.keys(errors).length>0&&<p className="error">Periksa isian yang masih tidak valid.</p>}</section></form>
    </div></Shell>;
}
