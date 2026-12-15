import React from 'react';
import { Link } from '@inertiajs/react';
import { ArrowRight, Bookmark, Heart, Sparkles, Star, Tags } from 'lucide-react';
import UserLayout from '@/layouts/UserLayout';
import AnimeCard from '@/components/atlas/anime-card';
import type { Anime, Recommendation } from '@/components/atlas/types';

type Stats = { ratings: number; watchlist: number; favorites: number; genres: number };
type RecentRating = { id: number; rating: number; anime?: Pick<Anime, 'slug' | 'title_romaji'> | null };
type Props = { stats: Stats; latestRatings: RecentRating[]; recommendations: Recommendation[]; suggestions: Anime[] };

export default function UserDashboard({ stats, latestRatings, recommendations, suggestions }: Props) {
    const featured = recommendations.length ? recommendations.map(row => row.anime) : suggestions;
    const personalised = recommendations.length > 0;
    const needsProfile = stats.genres === 0;

    return <UserLayout title="Dashboard pengguna">
        <div className="noct-dashboard-intro">
            <div><p className="noct-kicker">PERSONAL STUDIO / OVERVIEW</p><h1>Your next <em>story begins here.</em></h1><p>Lacak anime yang Anda ikuti dan temukan rekomendasi sesuai selera.</p></div>
            <Link className="noct-cta" href="/me/recommendations">Lihat rekomendasi <ArrowRight size={16}/></Link>
        </div>
        <div className="noct-hero-note">
            <div><span className="noct-note-overline"><Sparkles size={15}/> YOUR TASTE, YOUR UNIVERSE</span><h2>{stats.ratings >= 3 ? 'A better match with every rating.' : 'Start building your anime profile.'}</h2><p>{stats.ratings >= 3 ? 'Jelajahi pilihan anime dan perbarui rating untuk memperkuat rekomendasi.' : 'Beri rating pada setidaknya tiga anime yang pernah ditonton agar rekomendasi semakin personal.'}</p></div>
            <Link href="/anime" className="noct-note-link">Mulai jelajahi <ArrowRight size={17}/></Link>
            <div className="noct-deco-circle" aria-hidden="true"/>
        </div>
        <div className="noct-stat-grid">
            <Stat label="Anime dinilai" value={stats.ratings} icon={<Star size={19}/>} detail="Rating 1–10" />
            <Stat label="Watchlist" value={stats.watchlist} icon={<Bookmark size={19}/>} detail="Daftar tontonan" />
            <Stat label="Favorit" value={stats.favorites} icon={<Heart size={19}/>} detail="Judul tersimpan" />
            <Stat label="Genre pilihan" value={stats.genres} icon={<Tags size={19}/>} detail="Preferensi aktif" />
        </div>
        {needsProfile && <div className="noct-inline-notice"><strong>Lengkapi selera Anda.</strong><span>Pilih genre favorit agar sistem dapat memberikan rekomendasi sejak awal.</span><Link href="/me">Atur genre <ArrowRight size={15}/></Link></div>}
        <section className="noct-dash-section" aria-labelledby="user-anime-heading">
            <div className="noct-section-heading"><div><p className="noct-kicker">DISCOVERY / YOUR FEED</p><h2 id="user-anime-heading">{personalised ? 'Pilihan untuk Anda' : 'Jelajahi rekomendasi awal'}</h2><p>{personalised ? 'Hasil personal dari mesin rekomendasi.' : 'Pilihan katalog sementara; berikan rating untuk mengaktifkan personalisasi.'}</p></div><Link href={personalised ? '/me/recommendations' : '/anime'}>Lihat semua <ArrowRight size={16}/></Link></div>
            {featured.length > 0 ? <div className="noct-card-grid">{featured.map((anime, i) => <AnimeCard anime={anime} index={i} key={anime.id} />)}</div> : <div className="noct-empty">Belum ada anime yang belum dinilai dalam katalog. Tambahkan anime melalui Admin untuk memperluas pilihan.</div>}
        </section>
        <section className="noct-dash-section" aria-labelledby="recent-heading"><div className="noct-section-heading"><div><p className="noct-kicker">ACTIVITY / HISTORY</p><h2 id="recent-heading">Rating terbaru</h2></div><Link href="/me">Lihat koleksi <ArrowRight size={16}/></Link></div>
            <div className="noct-activity-list">{latestRatings.length ? latestRatings.map(row => <Link href={`/anime/${row.anime?.slug}`} className="noct-activity-item" key={row.id}><span>{row.anime?.title_romaji ?? 'Anime tidak tersedia'}</span><strong><Star size={14}/> {row.rating}/10</strong></Link>) : <div className="noct-empty">Belum ada rating. Beri nilai pada anime favorit Anda untuk memulai.</div>}</div>
        </section>
    </UserLayout>;
}

function Stat({label,value,icon,detail}:{label:string;value:number;icon:React.ReactNode;detail:string}) {
    return <div className="noct-stat"><div className="noct-stat-icon">{icon}</div><p>{label}</p><strong>{Number(value).toLocaleString('id-ID')}</strong><span>{detail}</span></div>;
}
