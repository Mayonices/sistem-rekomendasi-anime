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
            <div><p className="noct-kicker">PERSONAL STUDIO / OVERVIEW</p><h1>Dashboard yang lebih <em>personal.</em></h1><p>Ruang pribadi untuk memantau koleksi, rating, preferensi, dan rekomendasi anime Anda dalam satu halaman yang fokus.</p></div>
            <div className="noct-cta-row"><Link className="noct-cta" href="/me/recommendations">Lihat rekomendasi <ArrowRight size={16}/></Link><Link className="atlas-button-ghost" href="/anime">Jelajahi katalog <span>↗</span></Link></div>
        </div>
        <div className="noct-hero-note">
            <div><span className="noct-note-overline"><Sparkles size={15}/> YOUR TASTE, YOUR UNIVERSE</span><h2>{stats.ratings >= 3 ? 'Rekomendasi Anda semakin akurat.' : 'Bangun profil anime Anda lebih dulu.'}</h2><p>{stats.ratings >= 3 ? 'Anda sudah memiliki dasar preferensi yang cukup. Terus beri rating agar hasil Hybrid makin personal.' : 'Mulai dari memberi rating, menambahkan watchlist, dan memilih genre favorit agar sistem memahami selera Anda.'}</p></div>
            <Link href="/anime" className="noct-note-link">Mulai jelajahi <ArrowRight size={17}/></Link>
            <div className="noct-deco-circle" aria-hidden="true"/>
        </div>
        <div className="noct-stat-grid">
            <Stat label="Anime dinilai" value={stats.ratings} icon={<Star size={19}/>} detail="Rating 1–10" />
            <Stat label="Watchlist" value={stats.watchlist} icon={<Bookmark size={19}/>} detail="Daftar tontonan" />
            <Stat label="Favorit" value={stats.favorites} icon={<Heart size={19}/>} detail="Judul tersimpan" />
            <Stat label="Genre pilihan" value={stats.genres} icon={<Tags size={19}/>} detail="Preferensi aktif" />
        </div>
        {needsProfile && <div className="noct-inline-notice"><strong>Lengkapi selera Anda.</strong><span>Pilih genre favorit dan tambahkan minimal tiga rating agar rekomendasi menjadi lebih tepat.</span><Link href="/me">Atur preferensi <ArrowRight size={15}/></Link></div>}

        <div className="noct-grid-2">
            <section className="noct-mini-panel"><h3>{personalised ? 'Ringkasan personalisasi' : 'Mulai personalisasi'}</h3><p>{personalised ? 'Mesin rekomendasi telah menemukan anime yang sesuai berdasarkan kemiripan pengguna dan kesesuaian konten.' : 'Sistem masih menunggu interaksi awal Anda. Setelah beberapa rating, halaman rekomendasi akan terisi otomatis.'}</p><div className="noct-chip-row"><span className="noct-pill">{stats.ratings} rating</span><span className="noct-pill">{stats.watchlist} watchlist</span><span className="noct-pill">{stats.favorites} favorit</span></div><div className="noct-cta-row"><Link href="/me/recommendations" className="atlas-button-ghost">Buka rekomendasi <span>→</span></Link><Link href="/me" className="atlas-button-ghost">Lihat koleksi <span>→</span></Link></div></section>
            <section className="noct-mini-panel"><h3>Aktivitas terbaru</h3><p>Daftar interaksi terbaru Anda dengan katalog anime.</p><div className="noct-list">{latestRatings.length ? latestRatings.slice(0,4).map(row => <Link href={`/anime/${row.anime?.slug}`} key={row.id}><span>{row.anime?.title_romaji ?? 'Anime tidak tersedia'}</span><small>{row.rating}/10</small></Link>) : <div><span>Belum ada rating</span><small>Mulai dari katalog</small></div>}</div></section>
        </div>

        <section className="noct-dash-section" aria-labelledby="user-anime-heading">
            <div className="noct-section-heading"><div><p className="noct-kicker">DISCOVERY / YOUR FEED</p><h2 id="user-anime-heading">{personalised ? 'Pilihan untuk Anda' : 'Jelajahi rekomendasi awal'}</h2><p>{personalised ? 'Kombinasi hasil mesin rekomendasi Hybrid dan preferensi Anda.' : 'Pilihan katalog sementara sebelum sistem mempelajari profil Anda.'}</p></div><Link href={personalised ? '/me/recommendations' : '/anime'}>Lihat semua <ArrowRight size={16}/></Link></div>
            {featured.length > 0 ? <div className="noct-card-grid">{featured.map((anime, i) => <AnimeCard anime={anime} index={i} key={anime.id} />)}</div> : <div className="noct-empty">Belum ada anime yang belum dinilai dalam katalog. Tambahkan anime melalui Admin untuk memperluas pilihan.</div>}
        </section>
    </UserLayout>;
}

function Stat({label,value,icon,detail}:{label:string;value:number;icon:React.ReactNode;detail:string}) {
    return <div className="noct-stat"><div className="noct-stat-icon">{icon}</div><p>{label}</p><strong>{Number(value).toLocaleString('id-ID')}</strong><span>{detail}</span></div>;
}
