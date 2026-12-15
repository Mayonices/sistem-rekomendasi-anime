import React, {useState} from 'react';
import {Link,router} from '@inertiajs/react';
import UserLayout from '@/layouts/UserLayout';
import type {Anime,Genre} from '@/components/atlas/types';
type Rated = {id:number;rating:number;anime:Anime};
type Watch = {slug:string;title_romaji:string;cover_url:string|null;status:string};
export default function MyCollection({ratings,lists,genres,selectedGenres}:{ratings:Rated[];lists:Watch[];genres:Genre[];selectedGenres:number[]}) {
    const [selected,setSelected]=useState<number[]>(selectedGenres.map(Number));
    const toggle=(id:number)=>setSelected(prev=>prev.includes(id)?prev.filter(v=>v!==id):prev.length<5?[...prev,id]:prev);
    return <UserLayout title="Koleksi saya"><div className="atlas-container page-space"><p className="eyebrow">PRIVATE ARCHIVE / YOUR TASTE</p><div className="page-title-row"><h1>Your collection, <em>your rules.</em></h1><Link href="/me/recommendations" className="atlas-button">Lihat rekomendasi ↗</Link></div>
        <div className="profile-columns"><section className="panel"><p className="eyebrow">01 / GENRE PREFERENCES</p><h2>Pilih genre favorit</h2><p className="muted">Pilih 1–5 genre untuk membantu rekomendasi awal Anda.</p><div className="genre-selector">{genres.map(g=><button key={g.id} type="button" className={`genre-choice ${selected.includes(g.id)?'selected':''}`} onClick={()=>toggle(g.id)}>{selected.includes(g.id)?'✓ ':''}{g.name}</button>)}</div><button disabled={!selected.length} className="atlas-button" onClick={()=>router.post('/me/preferences',{genre_ids:selected},{preserveScroll:true})}>Simpan preferensi ↗</button></section>
        <section className="panel"><p className="eyebrow">02 / YOUR STATISTICS</p><h2>Watch history</h2><div className="profile-stat"><strong>{ratings.length}</strong><span>Anime yang telah Anda beri rating</span></div><div className="profile-stat"><strong>{lists.length}</strong><span>Anime dalam daftar tontonan</span></div></section></div>
        <div className="section-header"><div><p className="eyebrow">03 / RATING ARCHIVE</p><h2>Rated <em>stories.</em></h2></div></div>
        {ratings.length?<div className="simple-list">{ratings.map(r=><Link key={r.id} href={`/anime/${r.anime.slug}`} className="simple-list-row"><span>{r.anime.title_romaji}</span><strong>★ {r.rating} / 10</strong><i>↗</i></Link>)}</div>:<div className="empty-state">Belum ada rating. Kunjungi katalog dan nilai beberapa anime yang pernah ditonton.</div>}
        <div className="section-header"><div><p className="eyebrow">04 / WATCHLIST</p><h2>On your <em>radar.</em></h2></div></div>
        {lists.length?<div className="simple-list">{lists.map(w=><Link key={w.slug} href={`/anime/${w.slug}`} className="simple-list-row"><span>{w.title_romaji}</span><span className="pill">{w.status}</span><i>↗</i></Link>)}</div>:<div className="empty-state">Watchlist masih kosong.</div>}
    </div></UserLayout>;
}
