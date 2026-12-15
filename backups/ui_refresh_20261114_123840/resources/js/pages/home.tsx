import React from 'react';
import { Link } from '@inertiajs/react';
import Shell from '@/components/atlas/shell';
import AnimeCard from '@/components/atlas/anime-card';
import type { Anime } from '@/components/atlas/types';
export default function Home({featured,newest,stats}:{featured:Anime[];newest:Anime[];stats:{anime:number}}) {
    const hero=featured[0];
    return <Shell title="Anime discovery, reimagined"><section className="atlas-hero"><div className="atlas-container hero-grid">
        <div className="hero-content"><p className="eyebrow"><span className="eyebrow-line"/> YOUR ANIME, YOUR UNIVERSE · VOL. 01</p>
            <h1>Stories worth<br/><em>getting lost in.</em></h1>
            <p className="hero-description">Tidak perlu menjelajahi ribuan judul tanpa arah. Temukan anime yang selaras dengan selera Anda melalui rekomendasi yang memahami pilihan Anda.</p>
            <div className="hero-actions"><Link href="/anime" className="atlas-button">Mulai menjelajah <span>↗</span></Link><Link href="/me/recommendations" className="atlas-button-ghost">Rekomendasi personal <span>→</span></Link></div>
            <div className="hero-bottom"><span><strong>{stats.anime.toLocaleString('id-ID')}</strong><small>Anime dalam katalog</small></span><span className="hero-divider"/><span><strong>02</strong><small>Recommendation engines</small></span><span className="hero-divider"/><span><strong>01</strong><small>Your unique taste</small></span></div>
        </div>
        <div className="hero-art"><div className="hero-art-glow"/>
            <div className="hero-frame">{hero?.cover_url?<img src={hero.cover_url} alt={hero.title_romaji}/>:<div className="hero-abstract"><div className="hero-sun"/><div className="hero-horizon"/><span>NOCTURNE / 001</span></div>}
                <div className="hero-frame-overlay"><span>EDITOR'S SELECTION</span><strong>{hero?.title_romaji||'An infinite catalogue of stories'}</strong><p>{hero?.genres?.map(g=>g.name).slice(0,2).join('  ·  ')||'ANIME DISCOVERY'}</p></div></div>
            <div className="orbit-label orbit-label-top">01 — DISCOVER</div><div className="orbit-label orbit-label-bottom">CURATED FOR THE CURIOUS ↗</div>
        </div>
    </div></section>
    <div className="atlas-container"><div className="hairline"/><div className="section-header"><div><p className="eyebrow">01 / COMMUNITY FAVOURITES</p><h2>Featured <em>stories.</em></h2></div><Link href="/anime" className="text-link">Lihat semuanya <span>↗</span></Link></div>
        {featured.length ? <div className="anime-grid">{featured.slice(0,6).map((item,i)=><AnimeCard key={item.id} anime={item} index={i}/>)}</div> : <div className="empty-state">Belum ada anime dalam katalog. Admin dapat mengimpor demo CSV dari panel administrasi.</div>}
        <section className="discovery-banner"><div><p className="eyebrow">02 / THE INTELLIGENCE</p><h2>Two methods.<br/><em>One perfect fit.</em></h2><p>User-Based Collaborative Filtering + Content-Based Filtering. Dua cara memahami selera, satu pengalaman personal.</p><Link href="/me/recommendations" className="atlas-button">Cari anime yang cocok <span>↗</span></Link></div><div className="diagram-fancy"><div>01 <span>USER SIMILARITY</span></div><i>+</i><div>02 <span>CONTENT SIMILARITY</span></div><strong>HYBRID / YOUR TASTE</strong></div></section>
        <div className="section-header"><div><p className="eyebrow">03 / RECENT ADDITIONS</p><h2>Fresh to the <em>index.</em></h2></div><Link href="/anime?sort=newest" className="text-link">Explore new <span>↗</span></Link></div>
        <div className="anime-grid">{newest.slice(0,6).map(item=><AnimeCard key={item.id} anime={item}/>)}</div>
    </div></Shell>;
}
