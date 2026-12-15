import React, {FormEvent, useMemo, useState} from 'react';
import { router,Link } from '@inertiajs/react';
import Shell from '@/components/atlas/shell';
import AnimeCard from '@/components/atlas/anime-card';
import type {Anime,Genre,Pagination} from '@/components/atlas/types';

type Filters = { q?:string; genre?:string; year?:number|string; sort?:string };
export default function Browse({anime,genres,filters}:{anime:Pagination<Anime>;genres:Genre[];filters:Filters}){
    const resolved = useMemo(() => ({
        q: filters?.q ?? '',
        genre: filters?.genre ?? '',
        year: filters?.year ? String(filters.year) : '',
        sort: filters?.sort ?? 'popular',
    }), [filters]);
    const [q,setQ]=useState(resolved.q);const [genre,setGenre]=useState(resolved.genre);const [year,setYear]=useState(resolved.year);const [sortKey,setSortKey]=useState(resolved.sort);
    const submit=(e:FormEvent)=>{e.preventDefault();router.get('/anime',{q,genre,year,sort:sortKey},{preserveState:true,preserveScroll:true});};
    return <Shell title="Jelajahi katalog"><div className="atlas-container page-space"><p className="eyebrow">THE INDEX / EXPLORE</p><div className="page-title-row"><div><h1>Find your next <em>obsession.</em></h1><p>Jelajahi katalog berdasarkan judul, genre, tahun, dan urutan popularitas dengan tampilan yang lebih fokus dan rapi.</p></div><div className="noct-chip-row"><span className="noct-pill">{anime.total} judul</span><span className="noct-pill">Page {anime.current_page}/{anime.last_page}</span></div></div>
        <form onSubmit={submit} className="filter-bar"><label className="search-field"><span>⌕</span><input value={q} onChange={e=>setQ(e.target.value)} placeholder="Cari judul anime..." aria-label="Judul anime"/></label>
            <select aria-label="Genre" value={genre} onChange={e=>setGenre(e.target.value)}><option value="">Semua genre</option>{genres.map(g=><option key={g.id} value={g.slug}>{g.name}</option>)}</select>
            <input className="year-field" aria-label="Tahun" type="number" value={year} placeholder="Tahun" onChange={e=>setYear(e.target.value)} min="1950" max="2100" />
            <select aria-label="Urutkan" value={sortKey} onChange={e=>setSortKey(e.target.value)}><option value="popular">Popularitas</option><option value="score">Rating</option><option value="newest">Terbaru</option><option value="title">A — Z</option></select>
            <button className="atlas-button" type="submit">Terapkan ↗</button></form>
        <div className="results-count"><span>{anime.total} judul ditemukan</span><span>Gunakan filter untuk mempersempit katalog sesuai selera</span></div>
        {anime.data.length?<div className="anime-grid">{anime.data.map(item=><AnimeCard key={item.id} anime={item}/>)}</div>:<div className="empty-state">Tidak ada anime yang cocok. Coba ubah pencarian atau filter.</div>}
        <div className="pagination"><span>{anime.prev_page_url?<Link href={anime.prev_page_url}>← Sebelumnya</Link>:<span />}</span><span>{anime.next_page_url?<Link href={anime.next_page_url}>Berikutnya →</Link>:null}</span></div>
    </div></Shell>;
}
