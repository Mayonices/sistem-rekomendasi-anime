import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import Shell from '@/components/atlas/shell';
import AnimeCard from '@/components/atlas/anime-card';
import type { Anime } from '@/components/atlas/types';

type PageShared = { auth?: { user?: { role?: string } | null } };
export default function Home({featured,newest,stats}:{featured:Anime[];newest:Anime[];stats:{anime:number}}) {
    const hero=featured[0];
    const shared = usePage().props as PageShared;
    const user = shared.auth?.user;
    const primaryCta = user?.role === 'admin' ? '/admin' : user?.role === 'user' ? '/user/dashboard' : '/register';
    const primaryLabel = user?.role === 'admin' ? 'Buka console' : user?.role === 'user' ? 'Buka dashboard' : 'Mulai menjelajah';
    return <Shell title="Anime discovery, reimagined"><section className="atlas-hero"><div className="atlas-container hero-grid">
        <div className="hero-content"><p className="eyebrow"><span className="eyebrow-line"/> YOUR ANIME, YOUR UNIVERSE · VOL. 02</p>
            <h1>Stories worth<br/><em>getting lost in.</em></h1>
            <p className="hero-description">NOCTURNE memadukan pengalaman katalog anime yang elegan dengan sistem rekomendasi Hybrid, sehingga pengguna Guest, User, maupun Admin memiliki ruang kerja yang jelas dan nyaman.</p>
            <div className="hero-actions"><Link href={primaryCta} className="atlas-button">{primaryLabel} <span>↗</span></Link><Link href="/anime" className="atlas-button-ghost">Lihat katalog <span>→</span></Link></div>
            <div className="hero-bottom"><span><strong>{stats.anime.toLocaleString('id-ID')}</strong><small>Anime dalam katalog</small></span><span><strong>Hybrid</strong><small>UBCF + CBF engine</small></span><span><strong>3</strong><small>Guest · User · Admin</small></span></div>
        </div>
        <div className="hero-art"><div className="hero-art-glow"/>
            <div className="hero-frame">{hero?.cover_url?<img src={hero.cover_url} alt={hero.title_romaji}/>:<div className="hero-abstract"><div className="hero-sun"/><div className="hero-horizon"/><span>NOCTURNE / 002</span></div>}
                <div className="hero-frame-overlay"><span>EDITOR'S SELECTION</span><strong>{hero?.title_romaji||'An infinite catalogue of stories'}</strong><p>{hero?.genres?.map(g=>g.name).slice(0,3).join('  ·  ')||'ANIME DISCOVERY'}</p></div></div>
            <div className="orbit-label orbit-label-top">DISCOVER · CURATE · RECOMMEND</div><div className="orbit-label orbit-label-bottom">PERSONALISED EXPERIENCES ↗</div>
        </div>
    </div></section>
    <div className="atlas-container"><div className="hairline"/><div className="section-header"><div><p className="eyebrow">01 / GUEST EXPERIENCE</p><h2>Browse the <em>universe.</em></h2></div><Link href="/anime" className="text-link">Explore catalogue <span>↗</span></Link></div>
        {featured.length ? <div className="anime-grid">{featured.slice(0,6).map((item,i)=><AnimeCard key={item.id} anime={item} index={i}/>)}</div> : <div className="empty-state">Belum ada anime dalam katalog. Admin dapat mengimpor dataset dari panel administrasi.</div>}
        <section className="discovery-banner"><div><p className="eyebrow">02 / ROLE-BASED EXPERIENCE</p><h2>Clean pages for every<br/><em>type of user.</em></h2><p>Guest menikmati katalog publik, User mendapat dashboard personal dan rekomendasi, sedangkan Admin mengelola sistem dari console tersendiri.</p><div className="hero-actions"><Link href="/user/dashboard" className="atlas-button-ghost">User dashboard <span>→</span></Link><Link href="/admin" className="atlas-button-ghost">Admin console <span>→</span></Link></div></div><div className="diagram-fancy"><div>GUEST <span>PUBLIC WEBSITE</span></div><i>+</i><div>USER <span>PERSONAL DASHBOARD</span></div><i>+</i><div>ADMIN <span>MANAGEMENT CONSOLE</span></div><strong>ONE SYSTEM / THREE EXPERIENCES</strong></div></section>
        <div className="section-header"><div><p className="eyebrow">03 / RECENT ADDITIONS</p><h2>Fresh to the <em>index.</em></h2></div><Link href="/anime?sort=newest" className="text-link">Explore new <span>↗</span></Link></div>
        <div className="anime-grid">{newest.slice(0,6).map(item=><AnimeCard key={item.id} anime={item}/>)}</div>
    </div></Shell>;
}
