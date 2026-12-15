import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Bookmark, Compass, Heart, PlayCircle, Sparkles, Star, Tags } from 'lucide-react';
import UserLayout from '@/layouts/UserLayout';
import AnimeCard from '@/components/atlas/anime-card';
import type { Anime, Recommendation } from '@/components/atlas/types';
import '../../../css/nocturne-user-experience.css';

type Stats = { ratings: number; watchlist: number; favorites: number; genres: number };
type RecentRating = { id: number; rating: number; anime?: Pick<Anime, 'slug' | 'title_romaji'> | null };
type WatchEntry = { slug: string; title_romaji: string; cover_url: string | null; status: string };
type Props = {
    stats: Stats;
    latestRatings: RecentRating[];
    recommendations: Recommendation[];
    suggestions: Anime[];
    watching?: WatchEntry[];
};

const watchLabels: Record<string, string> = {
    planned: 'Ingin ditonton', watching: 'Sedang ditonton', completed: 'Selesai',
    on_hold: 'Ditunda', dropped: 'Berhenti',
};

export default function UserDashboard({ stats, latestRatings, recommendations, suggestions, watching = [] }: Props) {
    const shared = usePage().props as { auth?: { user?: { name?: string } | null } };
    const name = shared.auth?.user?.name?.trim() || 'Pengguna';
    const personalized = recommendations.length > 0;
    const featured = personalized
        ? recommendations.map((row) => row.anime).filter((anime): anime is Anime => Boolean(anime))
        : suggestions;
    const lead = featured[0] ?? null;
    const rest = featured.slice(1);

    return (
        <UserLayout title="Dashboard pengguna">
            <div className="nux-dashboard">
                <div className="nux-welcome">
                    <div>
                        <p className="nux-overline">NOCTURNE / RUANG PERSONAL</p>
                        <h1>Selamat datang, <em>{name}.</em></h1>
                        <p>Pantau koleksi, lanjutkan tontonan, dan temukan anime yang sesuai dengan minat Anda.</p>
                    </div>
                    <Link href="/anime" className="nux-link-button">Jelajahi anime <ArrowRight size={17}/></Link>
                </div>

                <div className="nux-stats" aria-label="Ringkasan aktivitas">
                    <QuickStat href="/me" icon={<Star size={18}/>} label="Anime dinilai" value={stats.ratings} note="Rating pribadi" />
                    <QuickStat href="/me" icon={<Bookmark size={18}/>} label="Daftar tontonan" value={stats.watchlist} note="Watchlist" />
                    <QuickStat href="/me" icon={<Heart size={18}/>} label="Favorit" value={stats.favorites} note="Anime disimpan" />
                    <QuickStat href="/me" icon={<Tags size={18}/>} label="Genre pilihan" value={stats.genres} note="Preferensi Anda" />
                </div>

                {stats.genres === 0 && (
                    <div className="nux-setup-note" role="note">
                        <Tags size={18}/>
                        <span><strong>Lengkapi preferensi genre.</strong> Pilihan genre membantu sistem memberikan rekomendasi awal.</span>
                        <Link href="/me">Atur genre <ArrowRight size={14}/></Link>
                    </div>
                )}

                <section className="nux-discovery" aria-labelledby="nux-discovery-heading">
                    <SectionHeading
                        eyebrow={personalized ? 'REKOMENDASI / PERSONAL' : 'JELAJAHI / KATALOG'}
                        title={personalized ? 'Direkomendasikan untuk Anda' : 'Mulai dari pilihan berikut'}
                        description={personalized
                            ? 'Rekomendasi dari sistem berdasarkan interaksi dan preferensi Anda; bukan urutan skor komunitas.'
                            : 'Pilihan dari katalog yang tersedia. Ini belum merupakan rekomendasi personal.'}
                        href={personalized ? '/me/recommendations' : '/anime'}
                        action="Lihat semua"
                    />

                    {lead ? (
                        <>
                            <Link href={`/anime/${lead.slug}`} className="nux-spotlight">
                                <div className="nux-spotlight-text">
                                    <span className="nux-spotlight-tag"><Sparkles size={14}/>{personalized ? 'PILIHAN UNTUK ANDA' : 'DARI KATALOG ANIME'}</span>
                                    <h3>{lead.title_romaji}</h3>
                                    <p className="nux-spotlight-genres">{(lead.genres ?? []).map((g) => g.name).slice(0, 3).join('  /  ') || 'Anime'}</p>
                                    <p className="nux-spotlight-summary">{lead.synopsis?.trim() || 'Buka detail anime untuk mengenal cerita dan memberikan rating pribadi.'}</p>
                                    <span className="nux-spotlight-action">Lihat detail anime <ArrowRight size={17}/></span>
                                </div>
                                <div className="nux-spotlight-art">
                                    {lead.cover_url ? <img src={lead.cover_url} alt={`Poster ${lead.title_romaji}`} loading="lazy"/> : <span>NOCTURNE</span>}
                                </div>
                            </Link>
                            {rest.length > 0 && (
                                <div className="nux-anime-row">{rest.map((anime) => <AnimeCard key={anime.id} anime={anime}/>)}</div>
                            )}
                        </>
                    ) : (
                        <div className="nux-empty"><Compass size={20}/><strong>Belum ada judul yang dapat direkomendasikan.</strong><span>Periksa anime yang tersedia atau perluas katalog melalui Admin.</span><Link href="/anime">Buka katalog <ArrowRight size={15}/></Link></div>
                    )}
                </section>

                <div className="nux-two-columns">
                    <section aria-labelledby="nux-watch-heading">
                        <SectionHeading eyebrow="KOLEKSI / WATCHLIST" title="Daftar tontonan" description="Judul yang ingin atau sedang Anda tonton." href="/me" action="Kelola koleksi" id="nux-watch-heading" />
                        <div className="nux-list">
                            {watching.length ? watching.map((entry) => (
                                <Link href={`/anime/${entry.slug}`} key={entry.slug} className="nux-list-item">
                                    <span className="nux-list-cover">{entry.cover_url ? <img src={entry.cover_url} alt="" loading="lazy"/> : <PlayCircle size={21}/>}</span>
                                    <span className="nux-list-copy"><strong>{entry.title_romaji}</strong><small>{watchLabels[entry.status] || 'Di daftar tontonan'}</small></span>
                                    <ArrowRight size={15}/>
                                </Link>
                            )) : (
                                <div className="nux-list-empty">Belum ada daftar tontonan. Simpan anime melalui halaman detail untuk memulainya.</div>
                            )}
                        </div>
                    </section>
                    <section aria-labelledby="nux-rating-heading">
                        <SectionHeading eyebrow="AKTIVITAS / RATING" title="Rating saya" description="Penilaian terakhir yang Anda simpan." href="/me" action="Semua rating" id="nux-rating-heading"/>
                        <div className="nux-list">
                            {latestRatings.length ? latestRatings.filter((entry) => entry.anime).map((entry) => (
                                <Link href={`/anime/${entry.anime!.slug}`} key={entry.id} className="nux-list-item">
                                    <span className="nux-list-icon"><Star size={16}/></span>
                                    <span className="nux-list-copy"><strong>{entry.anime!.title_romaji}</strong><small>Rating pribadi</small></span>
                                    <span className="nux-rating-score">{entry.rating}<small>/10</small></span>
                                </Link>
                            )) : (
                                <div className="nux-list-empty">Belum ada rating pribadi. Nilai anime yang pernah Anda tonton untuk memulai.</div>
                            )}
                        </div>
                    </section>
                </div>
            </div>
        </UserLayout>
    );
}

function QuickStat({ href, icon, label, value, note }: { href: string; icon: React.ReactNode; label: string; value: number; note: string }) {
    return <Link href={href} className="nux-stat"><span className="nux-stat-icon">{icon}</span><span className="nux-stat-value">{Number(value).toLocaleString('id-ID')}</span><span className="nux-stat-label">{label}</span><small>{note}</small></Link>;
}

function SectionHeading({ eyebrow, title, description, href, action, id }: { eyebrow: string; title: string; description: string; href: string; action: string; id?: string }) {
    return <div className="nux-section-heading"><div><p className="nux-overline">{eyebrow}</p><h2 id={id || 'nux-discovery-heading'}>{title}</h2><p>{description}</p></div><Link href={href}>{action} <ArrowRight size={15}/></Link></div>;
}
