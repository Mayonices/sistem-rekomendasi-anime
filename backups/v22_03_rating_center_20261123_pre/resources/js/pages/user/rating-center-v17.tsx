import { Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import UserLayout from '@/layouts/UserLayout';
import { ArrowLeft, ArrowRight, Check, ChevronLeft, ChevronRight, Film, Search, Star } from 'lucide-react';
import '../../../css/nocturne-rating-center-v17.css';

type Genre = { slug: string; name: string };
type Item = { id: number; slug: string; title: string; englishTitle: string | null; cover: string | null; genres: Genre[]; rating: number | null };
type Props = { items: Item[]; batchLimit: number; ratingResult: {changed: number; queued: boolean | null} | null };
type Filter = 'all' | 'unrated' | 'rated' | 'draft';
const pageSize = 12;

export default function RatingCenterV17({ items = [], batchLimit = 100, ratingResult = null }: Props) {
    const [query, setQuery] = useState('');
    const [genre, setGenre] = useState('');
    const [filter, setFilter] = useState<Filter>('all');
    const [page, setPage] = useState(1);
    const [draft, setDraft] = useState<Record<number, number>>({});
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [result, setResult] = useState(ratingResult);
    const pending = Object.keys(draft).length;
    const rated = items.filter(item => item.rating !== null).length;
    const genres = useMemo(() => Array.from(new Map(items.flatMap(item => item.genres.map(g => [g.slug, g] as const))).values()).sort((a,b) => a.name.localeCompare(b.name)), [items]);
    const filtered = useMemo(() => items.filter(item => {
        const q = query.trim().toLocaleLowerCase();
        return (!q || `${item.title} ${item.englishTitle ?? ''}`.toLocaleLowerCase().includes(q))
            && (!genre || item.genres.some(g => g.slug === genre))
            && (filter === 'all' || (filter === 'rated' && item.rating !== null) || (filter === 'unrated' && item.rating === null) || (filter === 'draft' && draft[item.id] !== undefined));
    }), [items, query, genre, filter, draft]);
    const pages = Math.max(1, Math.ceil(filtered.length / pageSize));
    const current = Math.min(page, pages);
    const visible = filtered.slice((current - 1) * pageSize, current * pageSize);

    useEffect(() => { setResult(ratingResult); }, [ratingResult]);
    useEffect(() => {
        if (!pending) return;
        const warn = (event: BeforeUnloadEvent) => { event.preventDefault(); event.returnValue = ''; };
        const cancel = router.on('before', event => {
            if (event.detail.visit.method === 'get' && !window.confirm('Rating yang belum disimpan akan hilang. Tinggalkan halaman?')) event.preventDefault();
        });
        window.addEventListener('beforeunload', warn);
        return () => { window.removeEventListener('beforeunload', warn); cancel(); };
    }, [pending]);

    function select(item: Item, score: number) {
        if (busy) return;
        if (draft[item.id] === undefined && score !== item.rating && pending >= batchLimit) {
            setError(`Maksimal ${batchLimit} perubahan per penyimpanan. Simpan dahulu untuk melanjutkan.`);
            return;
        }
        setError(''); setResult(null);
        setDraft(previous => {
            const next = {...previous};
            if (score === item.rating) delete next[item.id]; else next[item.id] = score;
            return next;
        });
    }
    function undo(id: number) {
        setDraft(previous => { const next = {...previous}; delete next[id]; return next; });
        setError('');
    }
    function save() {
        if (!pending || busy) return;
        setBusy(true); setError(''); setResult(null);
        router.post('/user/rating-center', { ratings: Object.entries(draft).map(([id, rating]) => ({anime_id: Number(id), rating})) }, {
            preserveScroll: true, preserveState: true,
            onSuccess: () => { setDraft({}); },
            onError: errors => setError(Object.values(errors).join(' ') || 'Rating belum disimpan. Coba lagi.'),
            onFinish: () => setBusy(false),
        });
    }
    return <UserLayout title="Rating Center">
        <main className="nr17">
            <header className="nr17-intro">
                <div><Link href="/user/dashboard" className="nr17-back"><ArrowLeft size={15}/> Dashboard</Link><p className="nr17-kicker">RUANG PERSONAL / RATING CENTER</p><h1>Setiap cerita, <em>sebuah penilaian.</em></h1><p>Nilai hanya anime yang pernah Anda tonton. Pilihan disimpan setelah Anda menekan Simpan rating.</p></div>
                <Link href="/me/recommendations" className="nr17-secondary">Rekomendasi saya <ArrowRight size={16}/></Link>
            </header>
            <section className="nr17-summary" aria-label="Ringkasan rating">
                <div><span>Katalog tersedia</span><strong>{items.length}</strong></div>
                <div><span>Sudah dinilai</span><strong>{rated}<small> / {items.length}</small></strong><progress value={rated} max={Math.max(1,items.length)} aria-label="Kemajuan rating"/></div>
                <div><span>Belum dinilai</span><strong>{items.length-rated}</strong></div>
                <div><span>Perubahan belum disimpan</span><strong className="nr17-accent">{pending}</strong></div>
            </section>
            <section className="nr17-controls" aria-label="Filter anime">
                <label className="nr17-search"><span>Cari judul</span><div><Search size={17}/><input value={query} onChange={e=>{setQuery(e.target.value);setPage(1);}} placeholder="Cari judul anime..."/></div></label>
                <label><span>Genre</span><select value={genre} onChange={e=>{setGenre(e.target.value);setPage(1);}}><option value="">Semua genre</option>{genres.map(g=><option key={g.slug} value={g.slug}>{g.name}</option>)}</select></label>
                <label><span>Status rating</span><select value={filter} onChange={e=>{setFilter(e.target.value as Filter);setPage(1);}}><option value="all">Semua anime</option><option value="unrated">Belum dinilai</option><option value="rated">Sudah dinilai</option><option value="draft">Perubahan belum disimpan</option></select></label>
            </section>
            <div className="nr17-listhead"><span>{filtered.length} judul ditemukan</span><span>Skala 1–10 · 1 sangat rendah, 10 sangat tinggi</span></div>
            <div className="nr17-list">
                {visible.map(item=>{
                    const changed = draft[item.id] !== undefined;
                    const selected = draft[item.id] ?? item.rating;
                    return <article className={`nr17-item${changed?' nr17-item-changed':''}`} key={item.id}>
                        <Link className="nr17-poster" href={`/anime/${item.slug}`} aria-label={`Detail ${item.title}`}>{item.cover ? <img src={item.cover} alt="" loading="lazy"/> : <Film size={28}/>}</Link>
                        <div className="nr17-meta"><Link href={`/anime/${item.slug}`} className="nr17-title">{item.title}</Link><span>{item.genres.map(g=>g.name).join(' · ') || 'Anime'}</span><small>{item.rating === null ? 'Belum dinilai' : `Rating tersimpan: ${item.rating}/10`}</small></div>
                        <div className="nr17-choice"><div className="nr17-choice-head"><span><Star size={14}/> {selected === null ? 'Pilih rating' : `${selected}/10`}{changed && ' · Belum disimpan'}</span>{changed && <button type="button" disabled={busy} className="nr17-text-button" onClick={()=>undo(item.id)}>Batalkan</button>}</div><div className="nr17-scale" role="group" aria-label={`Rating ${item.title}`}>{Array.from({length:10},(_,i)=>i+1).map(n=><button key={n} type="button" disabled={busy} aria-label={`${item.title}: ${n} dari 10`} aria-pressed={selected===n} className={selected===n?'nr17-selected':''} onClick={()=>select(item,n)}>{n}</button>)}</div></div>
                    </article>;
                })}
                {!visible.length && <div className="nr17-empty"><Film size={25}/><strong>Tidak ada anime yang cocok.</strong><button className="nr17-secondary" type="button" onClick={()=>{setQuery('');setGenre('');setFilter('all');setPage(1);}}>Reset filter</button></div>}
            </div>
            <nav className="nr17-pagination" aria-label="Halaman rating"><button type="button" disabled={current<=1} onClick={()=>setPage(current-1)}><ChevronLeft size={17}/> Sebelumnya</button><span>{current} / {pages}</span><button type="button" disabled={current>=pages} onClick={()=>setPage(current+1)}>Berikutnya <ChevronRight size={17}/></button></nav>
            <section className="nr17-save" aria-label="Simpan rating">
                <div aria-live="polite"><strong>{pending} perubahan dipilih</strong><small>{busy?'Penyimpanan berlangsung…':'Pilihan tetap ada saat mencari atau berganti halaman di Rating Center.'}</small>{error && <p className="nr17-error" role="alert">{error}</p>}{result && !error && <p className="nr17-result"><Check size={15}/>{result.changed===0?'Tidak ada perubahan rating.':`${result.changed} rating disimpan. ${result.queued?'Refresh rekomendasi telah dijadwalkan; worker harus aktif.':'Refresh belum terjadwal. Hubungi Admin.'}`}</p>}</div>
                <div className="nr17-actions"><button className="nr17-secondary" type="button" disabled={!pending||busy} onClick={()=>{setDraft({});setError('');}}>Reset pilihan</button><button className="nr17-primary" type="button" disabled={!pending||busy} onClick={save}>{busy?'Menyimpan…':`Simpan rating${pending?` (${pending})`:''}`} <Check size={17}/></button></div>
            </section>
        </main>
    </UserLayout>;
}
