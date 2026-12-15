import React, { useState } from 'react';
import type { FormEvent } from 'react';
import { Link, router } from '@inertiajs/react';
import Shell from '@/components/atlas/shell';
import AnimeCard from '@/components/atlas/anime-card';
import type { Anime, Genre, Pagination } from '@/components/atlas/types';

type BrowseFilters = {
    q?: string | null;
    genre?: string | null;
    year?: number | string | null;
    sort?: string | null;
};

type BrowseProps = {
    anime?: Pagination<Anime> | null;
    genres?: Genre[] | null;
    filters?: BrowseFilters | null;
};

export default function Browse({ anime, genres, filters }: BrowseProps) {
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

    const currentPage = Number(anime?.current_page ?? 1);
    const lastPage = Number(anime?.last_page ?? 1);
    const total = Number(anime?.total ?? 0);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/anime',
            { q: query, genre: selectedGenre, year: selectedYear, sort: orderBy },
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
                        <option value="popular">Popularitas</option>
                        <option value="score">Rating komunitas</option>
                        <option value="dataset">Skor dataset</option>
                        <option value="newest">Terbaru</option>
                        <option value="title">A — Z</option>
                    </select>
                    <button className="atlas-button" type="submit">Terapkan ↗</button>
                </form>

                <div className="results-count">
                    <span>{total} judul ditemukan</span>
                    <span>PAGE {String(currentPage).padStart(2, '0')} / {String(lastPage).padStart(2, '0')}</span>
                </div>

                {items.length > 0 ? (
                    <div className="anime-grid">
                        {items.map((item) => <AnimeCard key={item.id} anime={item} />)}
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
