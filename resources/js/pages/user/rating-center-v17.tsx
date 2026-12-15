import { Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import {
    Check,
    CircleAlert,
    Clock3,
    Film,
    RotateCcw,
    Search,
} from 'lucide-react';
import UserLayout from '@/layouts/UserLayout';
import '../../../css/nocturne-rating-center-v17.css';

type Genre = { slug: string; name: string };
type Item = {
    id: number;
    slug: string;
    title: string;
    englishTitle: string | null;
    cover: string | null;
    genres: Genre[];
    rating: number | null;
};
type RatingResult = { changed: number; queued: boolean | null };
type Props = {
    items: Item[];
    batchLimit: number;
    ratingResult: RatingResult | null;
    recommendationPending?: boolean;
};
type Filter = 'all' | 'unrated' | 'rated' | 'draft';
type Sort = 'title-asc' | 'title-desc' | 'rated-first' | 'unrated-first';

const pageSize = 12;
const scoreOptions = Array.from({ length: 10 }, (_, index) => index + 1);
const titleCollator = new Intl.Collator('id', {
    sensitivity: 'base',
    numeric: true,
});

export default function RatingCenterV17({
    items,
    batchLimit,
    ratingResult,
    recommendationPending = false,
}: Props) {
    const [query, setQuery] = useState('');
    const [genre, setGenre] = useState('');
    const [filter, setFilter] = useState<Filter>('all');
    const [sort, setSort] = useState<Sort>('title-asc');
    const [page, setPage] = useState(1);
    const [draft, setDraft] = useState<Record<number, number>>({});
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [result, setResult] = useState<RatingResult | null>(ratingResult);
    const submitting = useRef(false);

    const draftCount = Object.keys(draft).length;
    const ratedCount = items.filter((item) => item.rating !== null).length;
    const unratedCount = items.length - ratedCount;
    const completion =
        items.length > 0 ? Math.round((ratedCount / items.length) * 100) : 0;
    const genres = useMemo(
        () =>
            Array.from(
                new Map(
                    items.flatMap((item) =>
                        item.genres.map(
                            (entry) => [entry.slug, entry] as const,
                        ),
                    ),
                ).values(),
            ).sort((left, right) => left.name.localeCompare(right.name, 'id')),
        [items],
    );

    const filtered = useMemo(() => {
        const normalizedQuery = query.trim().toLocaleLowerCase('id');
        const matches = items.filter(
            (item) =>
                (!normalizedQuery ||
                    `${item.title} ${item.englishTitle ?? ''}`
                        .toLocaleLowerCase('id')
                        .includes(normalizedQuery)) &&
                (!genre || item.genres.some((entry) => entry.slug === genre)) &&
                (filter === 'all' ||
                    (filter === 'rated' && item.rating !== null) ||
                    (filter === 'unrated' && item.rating === null) ||
                    (filter === 'draft' && draft[item.id] !== undefined)),
        );

        return [...matches].sort((left, right) => {
            if (sort === 'title-desc')
                return titleCollator.compare(right.title, left.title);
            if (
                sort === 'rated-first' &&
                (left.rating === null) !== (right.rating === null)
            ) {
                return left.rating === null ? 1 : -1;
            }
            if (
                sort === 'unrated-first' &&
                (left.rating === null) !== (right.rating === null)
            ) {
                return left.rating === null ? -1 : 1;
            }
            return titleCollator.compare(left.title, right.title);
        });
    }, [items, query, genre, filter, sort, draft]);

    const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
    const currentPage = Math.min(page, pages);
    const visible = filtered.slice(
        (currentPage - 1) * pageSize,
        currentPage * pageSize,
    );
    const hasActiveFilters = Boolean(
        query.trim() || genre || filter !== 'all' || sort !== 'title-asc',
    );

    useEffect(() => setResult(ratingResult), [ratingResult]);

    useEffect(() => {
        if (!draftCount) return;

        const warnBeforeUnload = (event: BeforeUnloadEvent) => {
            event.preventDefault();
            event.returnValue = '';
        };
        const cancelNavigation = router.on('before', (event) => {
            if (
                event.detail.visit.method === 'get' &&
                !window.confirm(
                    'Rating yang belum disimpan akan hilang. Tinggalkan Rating Center?',
                )
            ) {
                event.preventDefault();
            }
        });

        window.addEventListener('beforeunload', warnBeforeUnload);
        return () => {
            window.removeEventListener('beforeunload', warnBeforeUnload);
            cancelNavigation();
        };
    }, [draftCount]);

    function selectScore(item: Item, score: number) {
        if (busy) return;
        if (
            draft[item.id] === undefined &&
            score !== item.rating &&
            draftCount >= batchLimit
        ) {
            setError(
                `Maksimal ${batchLimit} perubahan per penyimpanan. Simpan draft saat ini untuk melanjutkan.`,
            );
            return;
        }

        setError('');
        setResult(null);
        setDraft((previous) => {
            const next = { ...previous };
            if (score === item.rating) delete next[item.id];
            else next[item.id] = score;
            return next;
        });
    }

    function undoDraft(id: number) {
        setDraft((previous) => {
            const next = { ...previous };
            delete next[id];
            return next;
        });
        setError('');
    }

    function resetFilters() {
        setQuery('');
        setGenre('');
        setFilter('all');
        setSort('title-asc');
        setPage(1);
    }

    function resetDraft() {
        if (!draftCount || busy) return;
        if (
            !window.confirm(
                `Batalkan ${draftCount} perubahan yang belum disimpan? Rating tersimpan tidak akan berubah.`,
            )
        ) {
            return;
        }
        setDraft({});
        setError('');
        setResult(null);
    }

    function save() {
        if (!draftCount || busy || submitting.current) return;

        submitting.current = true;
        setBusy(true);
        setError('');
        setResult(null);
        router.post(
            '/user/rating-center',
            {
                ratings: Object.entries(draft).map(([id, rating]) => ({
                    anime_id: Number(id),
                    rating,
                })),
            },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setDraft({}),
                onError: (errors) => {
                    setError(
                        Object.values(errors).join(' ') ||
                            'Rating belum disimpan. Periksa pilihan lalu coba lagi.',
                    );
                },
                onFinish: () => {
                    submitting.current = false;
                    setBusy(false);
                },
            },
        );
    }

    const queueNotice = (() => {
        if (result?.changed === 0) {
            return {
                tone: 'neutral',
                icon: Check,
                title: 'Tidak ada rating yang berubah',
                copy: 'Nilai yang dikirim sama dengan rating tersimpan, jadi tidak ada refresh rekomendasi baru.',
            };
        }
        if (result && result.changed > 0 && result.queued === false) {
            return {
                tone: 'warning',
                icon: CircleAlert,
                title: `${result.changed} rating tersimpan; refresh belum dijadwalkan`,
                copy: 'Rating aman di database, tetapi pembaruan rekomendasi belum berhasil masuk antrean.',
            };
        }
        if (recommendationPending) {
            return {
                tone: 'pending',
                icon: Clock3,
                title: result?.changed
                    ? `${result.changed} rating tersimpan`
                    : 'Pembaruan rekomendasi sedang menunggu',
                copy: 'Refresh sudah dijadwalkan dan menunggu Queue Worker. Rating tersimpan tidak perlu dikirim ulang.',
            };
        }
        if (result && result.changed > 0 && result.queued) {
            return {
                tone: 'success',
                icon: Check,
                title: `${result.changed} rating tersimpan dan refresh telah dijadwalkan`,
                copy: 'Status antrean tidak lagi aktif. Buka halaman Rekomendasi untuk memeriksa hasil terbaru.',
            };
        }
        return {
            tone: 'neutral',
            icon: Clock3,
            title: 'Rating dan rekomendasi diproses terpisah',
            copy: 'Menyimpan rating tidak berarti rekomendasi langsung selesai dihitung oleh sistem.',
        };
    })();
    const QueueIcon = queueNotice.icon;

    return (
        <UserLayout title="Rating Center">
            <main className="nr17" aria-busy={busy}>
                <header className="nr17-intro">
                    <div>
                        <p className="nr17-kicker">RUANG PERSONAL / RATING</p>
                        <h1>Rating Center</h1>
                        <p>
                            Nilai anime yang sudah Anda tonton dalam skala 1–10.
                            Pilihan baru menjadi rating tersimpan setelah Anda
                            menekan tombol simpan.
                        </p>
                    </div>
                    <div className="nr17-intro-links">
                        <Link href="/user/dashboard">Dashboard</Link>
                        <Link href="/me/recommendations">Rekomendasi saya</Link>
                    </div>
                </header>

                <section
                    className="nr17-overview"
                    aria-labelledby="nr17-progress-title"
                >
                    <div className="nr17-progress-copy">
                        <span>KEMAJUAN RATING</span>
                        <div>
                            <strong id="nr17-progress-title">
                                {completion}% katalog dinilai
                            </strong>
                            <small>
                                {items.length > 0
                                    ? `${ratedCount} dari ${items.length} anime`
                                    : 'Katalog belum tersedia'}
                            </small>
                        </div>
                        <progress
                            value={ratedCount}
                            max={Math.max(1, items.length)}
                            aria-label={`${ratedCount} dari ${items.length} anime sudah dinilai`}
                        />
                    </div>
                    <dl className="nr17-counts">
                        <div>
                            <dt>Sudah dinilai</dt>
                            <dd>{ratedCount}</dd>
                        </div>
                        <div>
                            <dt>Belum dinilai</dt>
                            <dd>{unratedCount}</dd>
                        </div>
                        <div
                            className={
                                draftCount ? 'nr17-count-draft' : undefined
                            }
                        >
                            <dt>Draft perubahan</dt>
                            <dd>{draftCount}</dd>
                        </div>
                    </dl>
                </section>

                <section
                    className={`nr17-queue nr17-queue--${queueNotice.tone}`}
                    aria-live="polite"
                >
                    <QueueIcon size={20} aria-hidden="true" />
                    <div>
                        <strong>{queueNotice.title}</strong>
                        <p>{queueNotice.copy}</p>
                    </div>
                    <Link href="/me/recommendations">Periksa rekomendasi</Link>
                </section>

                <section
                    className="nr17-filter-panel"
                    aria-labelledby="nr17-filter-title"
                >
                    <div className="nr17-filter-heading">
                        <div>
                            <h2 id="nr17-filter-title">Cari dan pilih anime</h2>
                            <p>
                                Filter tidak menghapus draft yang belum
                                disimpan.
                            </p>
                        </div>
                        <button
                            type="button"
                            className="nr17-reset-filter"
                            disabled={!hasActiveFilters}
                            onClick={resetFilters}
                        >
                            <RotateCcw size={15} aria-hidden="true" /> Reset
                            filter
                        </button>
                    </div>
                    <div className="nr17-controls">
                        <label className="nr17-search">
                            <span>Cari judul</span>
                            <div>
                                <Search size={17} aria-hidden="true" />
                                <input
                                    value={query}
                                    onChange={(event) => {
                                        setQuery(event.target.value);
                                        setPage(1);
                                    }}
                                    placeholder="Judul Romaji atau Inggris"
                                />
                            </div>
                        </label>
                        <label>
                            <span>Genre</span>
                            <select
                                value={genre}
                                onChange={(event) => {
                                    setGenre(event.target.value);
                                    setPage(1);
                                }}
                            >
                                <option value="">Semua genre</option>
                                {genres.map((entry) => (
                                    <option key={entry.slug} value={entry.slug}>
                                        {entry.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label>
                            <span>Status rating</span>
                            <select
                                value={filter}
                                onChange={(event) => {
                                    setFilter(event.target.value as Filter);
                                    setPage(1);
                                }}
                            >
                                <option value="all">Semua anime</option>
                                <option value="unrated">Belum dinilai</option>
                                <option value="rated">Sudah dinilai</option>
                                <option value="draft">Draft perubahan</option>
                            </select>
                        </label>
                        <label>
                            <span>Urutkan</span>
                            <select
                                value={sort}
                                onChange={(event) => {
                                    setSort(event.target.value as Sort);
                                    setPage(1);
                                }}
                            >
                                <option value="title-asc">Judul A–Z</option>
                                <option value="title-desc">Judul Z–A</option>
                                <option value="unrated-first">
                                    Belum dinilai dulu
                                </option>
                                <option value="rated-first">
                                    Sudah dinilai dulu
                                </option>
                            </select>
                        </label>
                    </div>
                </section>

                <div className="nr17-listhead">
                    <strong>{filtered.length} judul</strong>
                    <span>
                        Halaman {currentPage} dari {pages} · Skala 1 sangat
                        rendah, 10 sangat tinggi
                    </span>
                </div>

                <div className="nr17-list">
                    {visible.map((item) => {
                        const draftRating = draft[item.id];
                        const changed = draftRating !== undefined;
                        const selectedRating = draftRating ?? item.rating;

                        return (
                            <article
                                className={`nr17-item${changed ? ' nr17-item--changed' : ''}`}
                                key={item.id}
                            >
                                <Link
                                    className="nr17-poster"
                                    href={`/anime/${item.slug}`}
                                    aria-label={`Buka detail ${item.title}`}
                                >
                                    {item.cover ? (
                                        <img
                                            src={item.cover}
                                            alt={`Poster ${item.title}`}
                                            loading="lazy"
                                        />
                                    ) : (
                                        <span>
                                            <Film
                                                size={25}
                                                aria-hidden="true"
                                            />
                                            <small>Poster belum tersedia</small>
                                        </span>
                                    )}
                                </Link>
                                <div className="nr17-meta">
                                    <Link
                                        href={`/anime/${item.slug}`}
                                        className="nr17-title"
                                    >
                                        {item.title}
                                    </Link>
                                    {item.englishTitle &&
                                        item.englishTitle !== item.title && (
                                            <span>{item.englishTitle}</span>
                                        )}
                                    <small>
                                        {item.genres
                                            .slice(0, 3)
                                            .map((entry) => entry.name)
                                            .join(' · ') ||
                                            'Genre belum tersedia'}
                                    </small>
                                </div>
                                <div className="nr17-choice">
                                    <div className="nr17-rating-state">
                                        <div>
                                            <span>Rating tersimpan</span>
                                            <strong>
                                                {item.rating === null
                                                    ? 'Belum dinilai'
                                                    : `${item.rating}/10`}
                                            </strong>
                                        </div>
                                        {changed && (
                                            <div className="nr17-draft-state">
                                                <span>Draft baru</span>
                                                <strong>
                                                    {draftRating}/10
                                                </strong>
                                            </div>
                                        )}
                                        {changed && (
                                            <button
                                                type="button"
                                                disabled={busy}
                                                className="nr17-undo"
                                                onClick={() =>
                                                    undoDraft(item.id)
                                                }
                                            >
                                                Batalkan draft
                                            </button>
                                        )}
                                    </div>
                                    <div
                                        className="nr17-scale"
                                        role="group"
                                        aria-label={`Pilih rating untuk ${item.title}`}
                                    >
                                        {scoreOptions.map((score) => {
                                            const isSaved =
                                                item.rating === score;
                                            const isDraft =
                                                changed &&
                                                draftRating === score;
                                            return (
                                                <button
                                                    key={score}
                                                    type="button"
                                                    disabled={busy}
                                                    aria-label={`${item.title}: ${score} dari 10${isSaved ? ', rating tersimpan' : ''}`}
                                                    aria-pressed={
                                                        selectedRating === score
                                                    }
                                                    className={`${isSaved ? 'nr17-score--saved' : ''}${isDraft ? ' nr17-score--draft' : ''}`.trim()}
                                                    onClick={() =>
                                                        selectScore(item, score)
                                                    }
                                                >
                                                    {score}
                                                </button>
                                            );
                                        })}
                                    </div>
                                    <div
                                        className="nr17-scale-legend"
                                        aria-hidden="true"
                                    >
                                        <span>
                                            <i />
                                            Tersimpan
                                        </span>
                                        <span>
                                            <i />
                                            Draft baru
                                        </span>
                                    </div>
                                </div>
                            </article>
                        );
                    })}

                    {!visible.length && (
                        <div className="nr17-empty">
                            <Film size={25} aria-hidden="true" />
                            <strong>
                                {items.length
                                    ? 'Tidak ada anime yang cocok dengan filter ini.'
                                    : 'Belum ada anime yang tersedia.'}
                            </strong>
                            {items.length > 0 && (
                                <p>
                                    Ubah kata kunci atau hapus filter untuk
                                    melihat judul lainnya.
                                </p>
                            )}
                            {hasActiveFilters && (
                                <button
                                    className="nr17-secondary"
                                    type="button"
                                    onClick={resetFilters}
                                >
                                    Hapus filter
                                </button>
                            )}
                        </div>
                    )}
                </div>

                {pages > 1 && (
                    <nav
                        className="nr17-pagination"
                        aria-label="Halaman rating"
                    >
                        <button
                            type="button"
                            disabled={currentPage <= 1}
                            onClick={() => setPage(currentPage - 1)}
                        >
                            Sebelumnya
                        </button>
                        <span>
                            Halaman {currentPage} dari {pages}
                        </span>
                        <button
                            type="button"
                            disabled={currentPage >= pages}
                            onClick={() => setPage(currentPage + 1)}
                        >
                            Berikutnya
                        </button>
                    </nav>
                )}

                <section
                    className={`nr17-save${draftCount ? ' nr17-save--active' : ''}`}
                    aria-label="Simpan rating"
                >
                    <div className="nr17-save-copy" aria-live="polite">
                        <strong>
                            {draftCount
                                ? `${draftCount} perubahan belum disimpan`
                                : 'Tidak ada draft perubahan'}
                        </strong>
                        <small>
                            {busy
                                ? 'Menyimpan rating ke database…'
                                : 'Draft tetap tersimpan saat Anda mencari, memfilter, atau berpindah halaman di Rating Center.'}
                        </small>
                        {error && (
                            <p className="nr17-error" role="alert">
                                <CircleAlert size={16} aria-hidden="true" />
                                {error}
                            </p>
                        )}
                        {result && result.changed > 0 && !error && (
                            <p className="nr17-result">
                                <Check size={16} aria-hidden="true" />
                                {result.changed} rating berhasil disimpan.
                            </p>
                        )}
                    </div>
                    <div className="nr17-actions">
                        <button
                            className="nr17-secondary"
                            type="button"
                            disabled={!draftCount || busy}
                            onClick={resetDraft}
                        >
                            Batalkan perubahan
                        </button>
                        <button
                            className="nr17-primary"
                            type="button"
                            disabled={!draftCount || busy}
                            onClick={save}
                        >
                            {busy
                                ? 'Menyimpan…'
                                : draftCount
                                  ? `Simpan ${draftCount} perubahan`
                                  : 'Simpan perubahan'}
                        </button>
                    </div>
                </section>
            </main>
        </UserLayout>
    );
}
