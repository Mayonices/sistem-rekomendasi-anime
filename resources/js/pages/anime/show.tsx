import '../../../css/nocturne-local-images.css';
import React, {useEffect,useState} from 'react';
import {Link,router,usePage} from '@inertiajs/react';
import Shell from '@/components/atlas/shell';
import type {Anime} from '@/components/atlas/types';
import RatingSource from '@/components/atlas/rating-source';
export default function AnimeShow({anime,rating,list,favorite}:{anime:Anime;rating:number|null;list:string|null;favorite:boolean}) {
    const user=(usePage().props as {auth?:{user?:{role?:string}|null}}).auth?.user;
    const [selected,setSelected]=useState<number | ''>(rating ?? '');
    useEffect(() => { setSelected(rating ?? ''); }, [anime.id, rating]);
    const canInteract=user?.role==='user';
    return <Shell title={anime.title_romaji}><div className="atlas-container page-space"><Link href="/anime" className="text-link">← Kembali ke katalog</Link>
        {anime.banner_url && <div className="na-banner"><img src={anime.banner_url} alt={`Banner ${anime.title_romaji}`} /></div>}<div className="detail-grid"><div className="detail-poster">{anime.cover_url?<img src={anime.cover_url} alt={anime.title_romaji}/>:<div className="poster-fallback"><strong>{anime.title_romaji}</strong></div>}</div>
            <div className="detail-content"><p className="eyebrow">ANIME / {anime.format||'UNKNOWN'} / {anime.season_year||'—'}</p><h1>{anime.title_romaji}</h1>{anime.title_english&&anime.title_english!==anime.title_romaji&&<p className="sub-title">{anime.title_english}</p>}
                <div className="detail-badges">{(anime.genres||[]).map(g=><Link key={g.id} href={`/anime?genre=${encodeURIComponent(g.slug)}`} className="pill">{g.name}</Link>)}</div>
                <RatingSource anime={anime} variant="detail"/><p className="nr6-explain"><strong>Perbedaan skor:</strong> rating komunitas dihitung dari penilaian pengguna NOCTURNE. Skor dataset adalah angka referensi yang tersimpan dalam metadata anime dan tidak berubah ketika Anda memberi rating.</p><div className="detail-metrics"><div><small>EPISODES</small><strong>{anime.episodes||'—'}</strong></div><div><small>AUDIENCE</small><strong>{anime.audience_rating||'—'}</strong></div></div>
                <div className="detail-synopsis"><h3>Sinopsis</h3><p>{anime.synopsis||'Sinopsis untuk judul ini belum tersedia.'}</p></div>
                {canInteract?<div className="interaction-panel"><h3>Koleksi saya</h3><div className="rating-control"><label htmlFor="user-rating">Rating saya</label><select id="user-rating" value={selected} onChange={e=>setSelected(e.target.value === "" ? "" : Number(e.target.value))}><option value="" disabled>Pilih rating 1–10</option>{Array.from({length:10},(_,i)=>i+1).map(i=><option key={i} value={i}>{i} / 10</option>)}</select>
                    <button className="atlas-button atlas-button-small" disabled={selected === ""} onClick={()=>{if(selected !== "")router.post(`/anime/${anime.slug}/rating`,{rating:selected},{preserveScroll:true})}}>{rating?'Perbarui':'Simpan'} rating</button>{rating!==null&&<button className="quiet-link" onClick={()=>router.delete(`/anime/${anime.slug}/rating`,{preserveScroll:true})}>Hapus</button>}</div>
                    <p className="nux-rating-help">Rating ini merupakan penilaian pribadi Anda, bukan skor komunitas. Pilih nilai secara sadar sebelum menyimpan.</p><div className="collection-actions"><select aria-label="Status tontonan" value={list||''} onChange={e=>router.post(`/anime/${anime.slug}/list`,{status:e.target.value},{preserveScroll:true})}><option value="" disabled>Tambahkan ke watchlist</option><option value="planned">Ingin ditonton</option><option value="watching">Sedang ditonton</option><option value="completed">Selesai</option><option value="on_hold">Ditunda</option><option value="dropped">Berhenti</option></select><button className="atlas-button-ghost" onClick={()=>router.post(`/anime/${anime.slug}/favorite`,{},{preserveScroll:true})}>{favorite?'♥ Favorit':'♡ Jadikan favorit'}</button></div>
                </div>:<div className="interaction-panel"><p>Masuk untuk memberi rating dan menyimpan anime ke koleksi.</p><Link href="/login" className="atlas-button">Masuk ke akun ↗</Link></div>}
            </div></div>
    </div></Shell>;
}
