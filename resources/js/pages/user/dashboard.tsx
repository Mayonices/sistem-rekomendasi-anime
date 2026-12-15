import React, { useEffect, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Bookmark, ChevronLeft, ChevronRight, Compass, Film, Layers3, PlayCircle, Sparkles } from 'lucide-react';
import UserLayout from '@/layouts/UserLayout';
import useRecommendationRefreshV14 from '@/hooks/use-recommendation-refresh-v14';
import AnimeCard from '@/components/atlas/anime-card';
import RecommendationWhy, { recommendationOrigin } from '@/components/atlas/recommendation-why';
import type { Anime, Recommendation } from '@/components/atlas/types';
import '../../../css/nocturne-user-experience.css';
import '../../../css/nocturne-user-discovery-v11.css';
import '../../../css/nocturne-rating-center-v17.css';
import '../../../css/nocturne-dashboard-v14.css';
import '../../../css/nocturne-explainability-v13.css';

type PreferredGenre = { id: number; name: string; slug: string };
type WatchEntry = { slug: string; title_romaji: string; cover_url: string | null; status: string };
type Props = {
    recommendations: Recommendation[];
    suggestions: Anime[];
    preferredGenres: PreferredGenre[];
    genrePicks: Anime[];
    newInCatalog: Anime[];
    watching: WatchEntry[];
    refreshPending?: boolean;
};

const watchLabels: Record<string, string> = {
    planned: 'Ingin ditonton',
    watching: 'Sedang ditonton',
    on_hold: 'Ditunda',
};

export default function UserDashboard({
    recommendations = [], suggestions = [], preferredGenres = [], genrePicks = [], newInCatalog = [], watching = [], refreshPending = false,
}: Props) {
    const shared = usePage().props as { auth?: { user?: { name?: string } | null } };
    const name = shared.auth?.user?.name?.trim() || 'Pengguna';
    useRecommendationRefreshV14(refreshPending, 'dashboard');
    const usableRecommendations = recommendations.filter((item) => Boolean(item.anime));
    const hasSystemPicks = usableRecommendations.length > 0;
    const isPersonal = usableRecommendations.length > 0 && usableRecommendations.every((item) => item.recommendation_source !== 'popular');
    const featured = hasSystemPicks
        ? usableRecommendations.map((item) => item.anime)
        : suggestions;
    const [featuredIndex, setFeaturedIndex] = useState(0);
    useEffect(() => setFeaturedIndex(0), [featured.length, featured[0]?.id]);
    const selectedIndex = featured.length ? featuredIndex % featured.length : 0;
    const lead = featured[selectedIndex] ?? null;
    const selectedRecommendation = hasSystemPicks ? usableRecommendations[selectedIndex] : null;
    const morePicks = featured.filter((_, index) => index !== selectedIndex).slice(0, 4);
    const discoveryLabel = selectedRecommendation ? recommendationOrigin(selectedRecommendation.recommendation_source) : 'JELAJAHI KATALOG';

    return (
        <UserLayout title="Dashboard pengguna">
            <div className="nux-dashboard nd11">
                <header className="nd11-intro">
                    <div>
                        <p className="nux-overline">NOCTURNE / RUANG MENONTON</p>
                        <h1>Cerita berikutnya, <em>{name}.</em></h1>
                        <p className="nd11-intro-copy">Temukan judul yang menarik, simpan untuk nanti, atau lanjutkan dari daftar tontonanmu.</p>
                    </div>
                    <Link className="nd11-explore-link" href="/anime"><Compass size={17} /> Jelajahi katalog <ArrowRight size={16} /></Link>
                </header>

                {refreshPending && (
                    <p className="nd14-refresh" role="status"><span className="nd14-refresh-dot" aria-hidden="true" /> Rekomendasi sedang diperbarui. Pilihan terbaru akan tampil otomatis.</p>
                )}
                <section className="nr17-dashboard-entry" aria-label="Rating Center">
                    <span><strong>Rating Center</strong><small>Nilai beberapa anime yang pernah Anda tonton dalam satu halaman.</small></span>
                    <Link href="/user/rating-center">Buka Rating Center</Link>
                </section>
                <div className="nd11-primary">
                    <section className="nd11-feature" aria-labelledby="nd11-feature-title">
                        <div className="nd11-section-heading">
                            <div>
                                <p className="nux-overline">01 / PILIHAN ANIME</p>
                                <h2 id="nd11-feature-title">{isPersonal ? 'Untuk selera Anda' : 'Mulai dari sini'}</h2>
                                <p>{isPersonal
                                    ? 'Pilihan berdasarkan data yang tersedia untuk akun Anda.'
                                    : 'Judul yang dapat Anda jelajahi. Belum tentu rekomendasi personal.'}</p>
                            </div>
                            {hasSystemPicks && <Link href="/me/recommendations">Semua rekomendasi <ArrowRight size={15} /></Link>}
                        </div>
                        {lead ? (
                            <>
                                <div className="nd11-hero-card">
                                    <Link href={`/anime/${lead.slug}`} className="nd11-hero-cover" aria-label={`Buka anime ${lead.title_romaji}`}>
                                        {lead.cover_url ? <img src={lead.cover_url} alt={`Poster ${lead.title_romaji}`} loading="lazy" /> : <div className="nd11-cover-empty"><Film size={26} /><span>NOCTURNE</span></div>}
                                    </Link>
                                    <div className="nd11-hero-content">
                                        <p className="nd11-feature-label"><Sparkles size={14} /> {discoveryLabel}</p>
                                        <h3>{lead.title_romaji}</h3>
                                        <p className="nd11-hero-genres">{(lead.genres ?? []).slice(0, 3).map((genre) => genre.name).join(' · ') || 'Anime pilihan'}</p>
                                        <p className="nd11-hero-summary">{lead.synopsis?.trim() || 'Buka halaman anime untuk melihat detail cerita dan memberikan rating pribadi.'}</p>
                                        {selectedRecommendation ? (
                                            <RecommendationWhy row={selectedRecommendation} compact />
                                        ) : (
                                            <div className="nx13-catalog-note"><strong>Asal pilihan</strong>Anime ini diambil dari katalog yang tersedia. Belum ada hasil rekomendasi personal untuk judul ini.</div>
                                        )}
                                        <Link href={`/anime/${lead.slug}`} className="nd11-view-anime">Lihat anime <ArrowRight size={16} /></Link>
                                        {featured.length > 1 && (
                                            <div className="nd11-choice-controls" aria-label="Navigasi pilihan anime">
                                                <span>{String(selectedIndex + 1).padStart(2, '0')} / {String(featured.length).padStart(2, '0')}</span>
                                                <button type="button" aria-label="Pilihan anime sebelumnya" onClick={() => setFeaturedIndex((value) => (value + featured.length - 1) % featured.length)}><ChevronLeft size={16} /></button>
                                                <button type="button" aria-label="Pilihan anime berikutnya" onClick={() => setFeaturedIndex((value) => (value + 1) % featured.length)}><ChevronRight size={16} /></button>
                                            </div>
                                        )}
                                    </div>
                                </div>
                                {morePicks.length > 0 && (
                                    <div className="nd11-small-picks" aria-label="Pilihan anime lainnya">
                                        {morePicks.map((anime) => (
                                            <Link key={anime.id} href={`/anime/${anime.slug}`} className="nd11-small-pick">
                                                <span className="nd11-small-poster">{anime.cover_url ? <img src={anime.cover_url} alt="" loading="lazy" /> : <Film size={17} />}</span>
                                                <span className="nd11-small-title">{anime.title_romaji}</span>
                                                <ArrowRight size={13} />
                                            </Link>
                                        ))}
                                    </div>
                                )}
                            </>
                        ) : (
                            <EmptySection title="Belum ada anime untuk ditampilkan." description="Kunjungi katalog untuk melihat judul yang sudah tersedia." href="/anime" action="Buka katalog" />
                        )}
                    </section>

                                        <div className="nd14-side-stack">
<aside className="nd11-library" aria-labelledby="nd11-library-title">
                        <div className="nd11-section-heading nd11-side-heading">
                            <div>
                                <p className="nux-overline">02 / KOLEKSI PRIBADI</p>
                                <h2 id="nd11-library-title">Daftar tontonan</h2>
                                <p>Judul yang Anda simpan untuk ditonton.</p>
                            </div>
                        </div>
                        <div className="nd11-library-items">
                            {watching.length > 0 ? watching.map((item) => (
                                <Link href={`/anime/${item.slug}`} className="nd11-library-item" key={item.slug}>
                                    <span className="nd11-library-cover">{item.cover_url ? <img src={item.cover_url} alt="" loading="lazy" /> : <PlayCircle size={19} />}</span>
                                    <span className="nd11-library-copy"><strong>{item.title_romaji}</strong><small>{watchLabels[item.status] || 'Dalam koleksi'}</small></span>
                                    <ArrowRight size={15} />
                                </Link>
                            )) : <div className="nd11-library-empty"><Bookmark size={23} /><strong>Belum ada judul disimpan.</strong><p>Temukan anime yang ingin ditonton, lalu tambahkan ke daftar tontonan.</p><Link href="/anime">Temukan anime <ArrowRight size={14} /></Link></div>}
                        </div>
                        <Link className="nd11-library-footer" href="/me">Buka koleksi saya <ArrowRight size={15} /></Link>
                    </aside>

<section className="nd11-genres" aria-labelledby="nd11-genres-title">
                    <div className="nd11-section-heading">
                        <div>
                            <p className="nux-overline">03 / PREFERENSI</p>
                            <h2 id="nd11-genres-title">Jelajahi genre favorit</h2>
                            <p>{preferredGenres.length > 0 ? 'Pilih genre untuk menemukan judul lainnya.' : 'Pilih genre favorit untuk memperkaya penemuan anime.'}</p>
                        </div>
                        <Link href="/me">Atur preferensi <ArrowRight size={15} /></Link>
                    </div>
                    {preferredGenres.length ? (
                        <div className="nd11-genre-links">{preferredGenres.map((genre) => <Link key={genre.id} href={`/anime?genre=${encodeURIComponent(genre.slug)}`}><Layers3 size={14} />{genre.name}<ArrowRight size={13} /></Link>)}</div>
                    ) : (
                        <div className="nd11-preferences-empty"><span>Belum ada genre pilihan.</span><Link href="/user/onboarding">Mulai panduan selera <ArrowRight size={15} /></Link></div>
                    )}
                </section>
                    </div>
                </div>

                {genrePicks.length > 0 && <AnimeShelf eyebrow="04 / SESUAI GENRE" title="Lebih banyak dari genre favorit" description="Judul yang berkaitan dengan genre yang Anda pilih dan belum diberi rating." anime={genrePicks} href="/anime" />}
                {newInCatalog.length > 0 && <AnimeShelf eyebrow="05 / BARU DI KATALOG" title="Baru ditambahkan ke NOCTURNE" description="Judul yang baru masuk katalog lokal, bukan berarti anime baru dirilis." anime={newInCatalog} href="/anime?sort=newest" />}

                <footer className="nd11-footer">
                    <span>NOCTURNE / ANIME DISCOVERY</span>
                    <p>Penilaian Anda disimpan sebagai rating pribadi. Daftar rekomendasi dan pilihan katalog ditampilkan secara terpisah.</p>
                </footer>
            </div>
        </UserLayout>
    );
}

function AnimeShelf({ eyebrow, title, description, anime, href }: { eyebrow: string; title: string; description: string; anime: Anime[]; href: string }) {
    return (
        <section className="nd11-shelf">
            <div className="nd11-section-heading"><div><p className="nux-overline">{eyebrow}</p><h2>{title}</h2><p>{description}</p></div><Link href={href}>Jelajahi <ArrowRight size={15}/></Link></div>
            <div className="nd11-shelf-grid">{anime.map((item) => <AnimeCard anime={item} key={item.id}/>)}</div>
        </section>
    );
}

function EmptySection({ title, description, href, action }: { title: string; description: string; href: string; action: string }) {
    return <div className="nd11-empty"><Compass size={22} /><strong>{title}</strong><p>{description}</p><Link href={href}>{action} <ArrowRight size={15}/></Link></div>;
}
