import React, { useState } from 'react';
import type { FormEvent } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import Shell from '@/components/atlas/shell';
import AnimeCard from '@/components/atlas/anime-card';
import type { Anime, Genre, Pagination } from '@/components/atlas/types';

type BrowseFilters = {
    q?: string | null;
    genre?: string | null;
    year?: number | string | null;
    sort?: string | null;
    my_rating?: string | null;
};

type BrowseProps = {
    anime?: Pagination<Anime> | null;
    genres?: Genre[] | null;
    filters?: BrowseFilters | null;
    myRatings?: Record<string, number> | null;
};

export default function Browse({ anime, genres, filters, myRatings }: BrowseProps) {
    // Inertia props can be temporarily incomplete, particularly during SSR / navigation.
    // Always normalize the incoming values before rendering the component.
    const initialFilters = filters && !Array.isArray(filters) ? filters : {};
    const items = Array.isArray(anime?.data) ? anime.data : [];
    const availableGenres = Array.isArray(genres) ? genres : [];

    const [query, setQuery] = useState(() => initialFilters.q ?? '');
    const [selectedGenre, setSelectedGenre] = useState(() => initialFilters.genre ?? '');
    const [selectedYear, setSelectedYear] = useState(() =>
        initialFilters.year == null ? '' : String(initialFilters.year),
    );
    const [orderBy, setOrderBy] = useState(() =>
        typeof initialFilters.sort === 'string' ? initialFilters.sort : 'popular',
    );

    const accountRole = (usePage().props as {auth?:{user?:{role?:string}|null}}).auth?.user?.role;
    const isUser = accountRole === 'user';
    const [ratedFilter, setRatedFilter] = useState(() => initialFilters.my_rating || 'all');
    const currentPage = Number(anime?.current_page ?? 1);
    const lastPage = Number(anime?.last_page ?? 1);
    const total = Number(anime?.total ?? 0);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/anime',
            { q: query, genre: selectedGenre, year: selectedYear, sort: orderBy, my_rating: isUser ? ratedFilter : "all" },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <Shell title="Jelajahi katalog">
            <div className="atlas-container page-space">
                <p className="eyebrow">THE INDEX / EXPLORE</p>
                <div className="page-title-row">
                    <h1>Find your next <em>obsession.</em></h1>
                    <p>Jelajahi katalog berdasarkan genre, judul, dan tahun rilis.</p>
                </div>

                <form onSubmit={submit} className="filter-bar">
                    <label className="search-field">
                        <span>⌕</span>
                        <input
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Cari judul anime..."
                            aria-label="Judul anime"
                        />
                    </label>
                    <select
                        aria-label="Genre"
                        value={selectedGenre}
                        onChange={(event) => setSelectedGenre(event.target.value)}
                    >
                        <option value="">Semua genre</option>
                        {availableGenres.map((g) => (
                            <option key={g.id} value={g.slug}>{g.name}</option>
                        ))}
                    </select>
                    <input
                        className="year-field"
                        aria-label="Tahun"
                        type="number"
                        value={selectedYear}
                        placeholder="Tahun"
                        onChange={(event) => setSelectedYear(event.target.value)}
                        min="1950"
                        max="2100"
                    />
                    <select
                        aria-label="Urutkan"
                        value={orderBy}
                        onChange={(event) => setOrderBy(event.target.value)}
                    >
                        <option value="popular">Paling banyak dinilai</option>
                        <option value="score">Rating komunitas</option>
                        <option value="dataset">Skor dataset</option>
                        <option value="newest">Terbaru</option>
                        <option value="title">A — Z</option>
                    </select>
                    <button className="atlas-button" type="submit">Terapkan ↗</button>
                </form>

                {isUser && <div className="nux-rating-filter"><label htmlFor="nux-rating-filter-select">Tampilkan berdasarkan rating saya</label><select id="nux-rating-filter-select" value={ratedFilter} onChange={(event) => setRatedFilter(event.target.value)}><option value="all">Semua anime</option><option value="unrated">Belum saya nilai</option><option value="rated">Sudah saya nilai</option></select><small>Klik Terapkan untuk menyaring daftar.</small></div>}
                <div className="results-count">
                    <span>{total} judul ditemukan</span>
                    <span>PAGE {String(currentPage).padStart(2, '0')} / {String(lastPage).padStart(2, '0')}</span>
                </div>

                {items.length > 0 ? (
                    <div className="anime-grid">
                        {items.map((item) => <AnimeCard key={item.id} anime={item} showMyRating={isUser} personalRating={myRatings?.[String(item.id)] ?? null} />)}
                    </div>
                ) : (
                    <div className="empty-state">Tidak ada anime yang cocok. Coba ubah pencarian atau filter.</div>
                )}

                <div className="pagination">
                    <span>{anime?.prev_page_url ? <Link href={anime.prev_page_url}>← Sebelumnya</Link> : null}</span>
                    <span>{anime?.next_page_url ? <Link href={anime.next_page_url}>Berikutnya →</Link> : null}</span>
                </div>
            </div>
        </Shell>
    );
}
