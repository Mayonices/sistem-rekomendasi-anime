import React, { useMemo, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import {
    ArrowLeft, ArrowRight, Check, ChevronRight, Clapperboard, Compass,
    Film, Heart, Search, ShieldCheck, SkipForward, Sparkles, Star,
} from 'lucide-react';
import UserLayout from '@/layouts/UserLayout';
import '../../../css/nocturne-onboarding-v12.css';

type Genre = { id: number; name: string; slug: string };
type Anime = {
    id: number;
    slug: string;
    title_romaji: string;
    title_english: string | null;
    cover_url: string | null;
    format: string | null;
    season_year: number | null;
    genres: Genre[];
};
type Props = {
    genres: Genre[];
    anime: Anime[];
    selectedGenres: number[];
    ratedAnimeIds: number[];
};
type RatingInput = { anime_id: number; rating: number };

export default function Onboarding({ genres = [], anime = [], selectedGenres = [], ratedAnimeIds = [] }: Props) {
    const [step, setStep] = useState<1 | 2>(1);
    const [selected, setSelected] = useState<number[]>(selectedGenres.map(Number).slice(0, 5));
    const [scores, setScores] = useState<Record<number, number>>({});
    const [search, setSearch] = useState('');
    const [expanded, setExpanded] = useState(false);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const ratingEntries: RatingInput[] = useMemo(() => Object.entries(scores)
        .filter(([, rating]) => Number.isInteger(rating) && rating >= 1 && rating <= 10)
        .map(([animeId, rating]) => ({ anime_id: Number(animeId), rating })), [scores]);
    const ratedSet = useMemo(() => new Set(ratedAnimeIds.map(Number)), [ratedAnimeIds]);
    const filtered = useMemo(() => {
        const q = search.trim().toLocaleLowerCase();
        if (!q) return anime;
        return anime.filter((a) => [a.title_romaji, a.title_english ?? '', ...(a.genres ?? []).map((g) => g.name)]
            .some((text) => text.toLocaleLowerCase().includes(q)));
    }, [anime, search]);
    const visible = search.trim() || expanded ? filtered : filtered.slice(0, 18);

    const toggleGenre = (id: number) => {
        setErrors({});
        setSelected((current) => current.includes(id)
            ? current.filter((item) => item !== id)
            : current.length < 5 ? [...current, id] : current);
    };
    const save = () => {
        if (selected.length === 0) {
            setStep(1);
            setErrors({ genre_ids: 'Pilih minimal satu genre untuk menyimpan preferensi.' });
            return;
        }
        router.post('/user/onboarding/complete', { genre_ids: selected, ratings: ratingEntries }, {
            preserveScroll: true,
            onStart: () => { setErrors({}); setBusy(true); },
            onError: (invalid) => setErrors(invalid),
            onFinish: () => setBusy(false),
        });
    };
    const skip = () => {
        if (busy) return;
        router.post('/user/onboarding/skip', {}, {
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
        });
    };

    return <UserLayout title="Kenali selera anime">
        <main className="ob12">
            <div className="ob12-topline"><Link href="/user/dashboard"><ArrowLeft size={15} /> Dashboard</Link><span>NOCTURNE / PANDUAN AWAL</span></div>
            <div className="ob12-intro">
                <p className="ob12-eyebrow">PERSONALISASI, SESUAI PILIHAN ANDA</p>
                <h1>Mulai dengan cerita<br /><em>yang Anda sukai.</em></h1>
                <p>Kenalkan selera menonton Anda lewat genre favorit. Anda juga boleh menilai anime yang benar-benar pernah ditonton. Semuanya bisa diubah nanti.</p>
            </div>

            <nav className="ob12-steps" aria-label="Tahapan panduan">
                <button type="button" onClick={() => setStep(1)} className={`ob12-step ${step === 1 ? 'active' : 'done'}`} aria-current={step === 1 ? 'step' : undefined}>
                    <span>{step === 2 ? <Check size={14} /> : '01'}</span><div><strong>Genre favorit</strong><small>Pilih 1–5 genre</small></div>
                </button>
                <div className="ob12-step-rule" aria-hidden="true" />
                <button type="button" onClick={() => { if (selected.length) setStep(2); }} disabled={!selected.length} className={`ob12-step ${step === 2 ? 'active' : ''}`} aria-current={step === 2 ? 'step' : undefined}>
                    <span>02</span><div><strong>Anime yang pernah ditonton</strong><small>Rating bersifat opsional</small></div>
                </button>
            </nav>

            {step === 1 ? <section className="ob12-panel" aria-labelledby="ob12-step-title">
                <div className="ob12-panel-heading">
                    <span className="ob12-section-icon"><Heart size={22} /></span>
                    <div><p className="ob12-eyebrow">LANGKAH 01 / PREFERENSI</p><h2 id="ob12-step-title">Genre apa yang paling menarik?</h2><p>Pilih maksimal lima. Genre pilihan membantu sistem mengenali konten yang Anda sukai.</p></div>
                </div>
                <div className="ob12-limit"><span>{selected.length} dari 5 genre dipilih</span><span>Anda bisa menggantinya di Koleksi & Preferensi</span></div>
                {genres.length ? <div className="ob12-genres">
                    {genres.map((genre) => <button key={genre.id} type="button" aria-pressed={selected.includes(genre.id)}
                        className={`ob12-genre ${selected.includes(genre.id) ? 'selected' : ''}`}
                        onClick={() => toggleGenre(genre.id)} disabled={busy || (!selected.includes(genre.id) && selected.length === 5)}>
                        <span>{genre.name}</span>{selected.includes(genre.id) ? <Check size={17} /> : <span className="ob12-plus">+</span>}
                    </button>)}
                </div> : <p className="ob12-empty">Belum ada genre aktif. Admin perlu menambahkan genre ke katalog terlebih dahulu.</p>}
                {errors.genre_ids && <p className="ob12-error" role="alert">{errors.genre_ids}</p>}
                <footer className="ob12-actions"><button type="button" className="ob12-quiet" onClick={skip} disabled={busy}><SkipForward size={15} /> Lewati panduan</button>
                    <button type="button" className="ob12-primary" onClick={() => setStep(2)} disabled={!selected.length || busy}>Lanjut ke anime <ArrowRight size={16} /></button>
                </footer>
            </section> : <section className="ob12-panel" aria-labelledby="ob12-step-title">
                <div className="ob12-panel-heading">
                    <span className="ob12-section-icon"><Star size={22} /></span>
                    <div><p className="ob12-eyebrow">LANGKAH 02 / PENILAIAN PRIBADI</p><h2 id="ob12-step-title">Sudah pernah menonton yang mana?</h2><p>Berikan rating hanya pada anime yang benar-benar sudah Anda tonton. Tidak perlu menilai semuanya.</p></div>
                </div>
                <div className="ob12-search-row"><label className="ob12-search"><Search size={17} /><input type="search" placeholder="Cari judul atau genre anime..." value={search} onChange={(e) => { setSearch(e.target.value); setExpanded(false); }}/></label>
                    <span>{ratingEntries.length} anime dipilih untuk dinilai</span></div>
                <div className="ob12-anime-grid">
                    {visible.map((item) => {
                        const chosen = scores[item.id];
                        return <article className={`ob12-anime ${chosen ? 'chosen' : ''}`} key={item.id}>
                            <div className="ob12-anime-cover">{item.cover_url ? <img src={item.cover_url} alt={`Poster ${item.title_romaji}`} loading="lazy" /> : <div className="ob12-poster-empty"><Film size={23} /></div>}</div>
                            <div className="ob12-anime-info"><h3>{item.title_romaji}</h3><p>{item.season_year || 'Tahun belum tersedia'} · {item.format || 'Anime'}</p>
                                <small>{(item.genres || []).slice(0, 2).map((g) => g.name).join(' · ') || 'Genre belum tersedia'}</small>
                                {ratedSet.has(item.id) && <span className="ob12-previous">Sudah pernah Anda nilai</span>}
                                <label htmlFor={`ob12-score-${item.id}`}>Rating saya (opsional)</label>
                                <select id={`ob12-score-${item.id}`} value={chosen ?? ''} disabled={busy}
                                    onChange={(event) => setScores((current) => {
                                        const next = { ...current };
                                        const val = event.target.value;
                                        if (!val) delete next[item.id]; else next[item.id] = Number(val);
                                        return next;
                                    })}>
                                    <option value="">Belum dipilih</option>
                                    {Array.from({ length: 10 }, (_, i) => i + 1).map((i) => <option value={i} key={i}>{i} / 10</option>)}
                                </select>
                            </div>
                        </article>;
                    })}
                </div>
                {!visible.length && <p className="ob12-empty"><Compass size={18} /> Judul tidak ditemukan. Anda juga dapat menilai anime lain lewat katalog.</p>}
                {!search.trim() && !expanded && filtered.length > visible.length && <button className="ob12-showmore" type="button" onClick={() => setExpanded(true)}>Tampilkan judul lainnya <ChevronRight size={15}/></button>}
                <div className="ob12-note"><ShieldCheck size={19}/><p><strong>Tidak ada rating otomatis.</strong> Pilihan kosong tidak akan disimpan. Anda bisa melewati penilaian dan tetap menyelesaikan panduan.</p></div>
                {Object.keys(errors).length > 0 && <p className="ob12-error" role="alert">{Object.values(errors)[0]}</p>}
                <footer className="ob12-actions"><button type="button" className="ob12-quiet" onClick={() => setStep(1)} disabled={busy}><ArrowLeft size={15} /> Kembali</button>
                    <div className="ob12-final-actions"><button type="button" className="ob12-quiet" onClick={skip} disabled={busy}>Lewati semuanya</button>
                        <button type="button" className="ob12-primary" onClick={save} disabled={busy}>{busy ? 'Menyimpan...' : 'Simpan preferensi & selesai'} <ArrowRight size={16}/></button></div>
                </footer>
            </section>}
            <div className="ob12-bottom"><Clapperboard size={16} /> Tidak ada rating yang dibuat oleh sistem. Setiap penilaian berasal dari pilihan Anda sendiri. <Link href="/anime">Lihat katalog <Sparkles size={13}/></Link></div>
        </main>
    </UserLayout>;
}
