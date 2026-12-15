import React from 'react';
import {Link,router} from '@inertiajs/react';
import UserLayout from '@/layouts/UserLayout';
import AnimeCard from '@/components/atlas/anime-card';
import type {Recommendation} from '@/components/atlas/types';
export default function Recommendations({recommendations,ratingCount,genreCount}:{recommendations:Recommendation[];ratingCount:number;genreCount:number}){
    const cold=ratingCount<3;
    return <UserLayout title="Dibuat untuk Anda"><div className="atlas-container page-space"><p className="eyebrow">PERSONALISED ENGINE / HYBRID V1</p><div className="page-title-row"><h1>Made for <em>your taste.</em></h1><p>Rekomendasi disusun dari preferensi konten dan pola rating pengguna dengan selera serupa.</p></div>
        <div className="method-strip"><span><b>01</b> User-Based Collaborative</span><span className="method-plus">+</span><span><b>02</b> Content-Based Filtering</span><span className="method-equals">=</span><strong>YOUR PERSONAL INDEX</strong></div>
        {cold&&<div className="info-banner"><div><strong>Rekomendasi awal sedang dibangun</strong><p>{genreCount===0?'Pilih genre favorit pada profil agar daftar lebih personal.':'Beri rating sedikitnya 3 anime untuk membantu sistem menemukan pengguna yang memiliki pola penilaian serupa.'}</p></div><Link href="/me" className="text-link">Ubah preferensi ↗</Link></div>}
        {recommendations.length?<div className="recommendation-grid">{recommendations.map((r,i)=><div key={r.id} className="rec-wrapper"><AnimeCard anime={r.anime} index={i} score={r.final_score}/><div className="rec-explanation"><span>{r.recommendation_source.toUpperCase()}</span><p>{r.reason_json?.matched_genres?.length ? `Mirip dengan selera genre: ${r.reason_json.matched_genres.join(', ')}` : r.recommendation_source==='popular'?'Populer di katalog':'Dihitung dari pola rating dan kesamaan konten.'}</p><button type="button" onClick={()=>router.post(`/anime/${r.anime.slug}/hide`,{},{preserveScroll:true})}>Tidak tertarik ×</button></div></div>)}</div>:<div className="empty-state">Belum ada kandidat anime. Periksa katalog, atau tambahkan dataset dari panel admin.</div>}
    </div></UserLayout>;
}
