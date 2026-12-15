import React, { FormEvent, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { Archive, ArrowRight, FilePenLine, Film, Globe2, Plus, Search, SlidersHorizontal } from 'lucide-react';
import AdminLayout from '@/layouts/AdminLayout';
import CreateGenreModal from '@/components/admin/CreateGenreModal';
import type { Anime, Pagination } from '@/components/atlas/types';
import { communitySnapshot, ratingNumber } from '@/components/atlas/rating-source';
import '../../../../css/nocturne-upgrade-v5.css';

type Filters = { q?: string; status?: string };
type Counts = { active: number; public: number; draft: number; archived: number };
type Props = { anime: Pagination<Anime>; filters?: Filters; counts: Counts; flashSuccess?: string | null };
const tabs = [
    { key: 'all', label: 'Semua aktif' },
    { key: 'public', label: 'Tayang publik' },
    { key: 'draft', label: 'Draft' },
];

export default function AnimeAdmin({ anime, filters, counts, flashSuccess }: Props) {
    const [q, setQ] = useState(typeof filters?.q === 'string' ? filters.q : '');
    const status = typeof filters?.status === 'string' ? filters.status : 'all';
    const [busyId, setBusyId] = useState<number | null>(null);
    const [genreModalOpen, setGenreModalOpen] = useState(false);
    const [genreToast, setGenreToast] = useState('');
    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/anime', { q, status }, { preserveState: true, replace: true });
    };
    const archive = (item: Anime) => {
        if (!window.confirm(`Arsipkan "${item.title_romaji}"? Rating dan koleksi pengguna tetap tersimpan.`)) return;
        setBusyId(item.id);
        router.delete(`/admin/anime/${item.slug}`, {
            preserveScroll: true,
            onFinish: () => setBusyId(null),
        });
    };
    const totals = [
        { label: 'Aktif', value: counts.active, icon: Film },
        { label: 'Tayang publik', value: counts.public, icon: Globe2 },
        { label: 'Draft', value: counts.draft, icon: FilePenLine },
        { label: 'Diarsipkan', value: counts.archived, icon: Archive },
    ];
    const sharedFlash = (usePage().props as { flash?: { success?: string } }).flash?.success;
    return <AdminLayout title="Kelola anime">
        {genreToast && <div className="ngm-success" role="status"><Plus size={17}/>{genreToast}</div>}
        {flashSuccess && !sharedFlash && <div role="status" className="noct-toast">{flashSuccess}</div>}
        <section className="n5-heading">
            <div><p className="noct-kicker">ADMIN / CATALOGUE</p><h1>Manajemen <em>anime.</em></h1><p>Kelola katalog aktif, periksa status publikasi, dan pulihkan judul melalui halaman arsip.</p></div>
            <div className="ngm-heading-actions">
                <button type="button" className="ngm-add-trigger" onClick={() => { setGenreToast(''); setGenreModalOpen(true); }}><Plus size={17}/> Tambah Genre</button>
                <Link href="/admin/anime/create" className="noct-cta"><Plus size={17}/> Tambah anime</Link>
            </div>
        </section>
        <div className="n5-kpis">{totals.map(({ label, value, icon: Icon }) =>
            <div className="n5-kpi" key={label}><Icon size={18}/><span>{label}</span><strong>{value.toLocaleString('id-ID')}</strong></div>
        )}</div>
        <div className="n5-toolbar">
            <div className="n5-tabs" aria-label="Filter status anime">
                {tabs.map(tab => <Link key={tab.key} href={`/admin/anime?status=${tab.key}${q ? '&q='+encodeURIComponent(q) : ''}`} className={`n5-tab ${status===tab.key?'n5-tab--active':''}`}>{tab.label}</Link>)}
                <Link href="/admin/anime/archived" className="n5-tab n5-tab--archive"><Archive size={15}/> Arsip <span>{counts.archived}</span></Link>
            </div>
            <form className="n5-search" onSubmit={submit}><Search size={16}/><input aria-label="Cari judul anime" placeholder="Cari judul anime..." value={q} onChange={e=>setQ(e.target.value)}/><button type="submit">Cari</button></form>
        </div>
        <div className="n5-table-wrap"><table className="n5-table">
            <thead><tr><th>Anime</th><th>Tahun / Format</th><th>Status</th><th>Komunitas</th><th>Skor dataset</th><th className="n5-right">Tindakan</th></tr></thead>
            <tbody>{anime.data.map(item => {
                const visible = item.is_published && !item.is_adult && ['GENERAL','TEEN'].includes(item.audience_rating ?? '');
                const label = !item.is_published ? 'Draft' : visible ? 'Tayang' : 'Dibatasi';
                return <tr key={item.id}>
                    <td><div className="n5-title-cell"><div className="n5-thumb">{item.cover_url ? <img src={item.cover_url} alt="" loading="lazy"/> : <Film size={21}/>}</div><div><strong>{item.title_romaji}</strong><small>{(item.genres || []).slice(0,3).map(g=>g.name).join(' · ') || 'Belum ada genre'}</small></div></div></td>
                    <td>{item.season_year ?? '—'}<small>{item.format || '—'}</small></td>
                    <td><span className={`n5-status n5-status--${visible?'live':!item.is_published?'draft':'restricted'}`}>{label}</span></td>
                    <td><div className="nr6-admin-rating"><strong>{communitySnapshot(item).score ?? '—'}</strong><small>{communitySnapshot(item).count.toLocaleString('id-ID')} penilaian</small></div></td><td><div className="nr6-admin-rating"><strong>{ratingNumber(item.external_score) ?? '—'}</strong><small>Metadata katalog</small></div></td>
                    <td><div className="n5-actions"><Link href={`/admin/anime/${item.slug}/edit`}>Edit <ArrowRight size={14}/></Link><button type="button" disabled={busyId===item.id} onClick={()=>archive(item)}>{busyId===item.id?'Memproses...':'Arsipkan'}</button></div></td>
                </tr>;
            })}</tbody>
        </table>{anime.data.length===0 && <div className="n5-empty"><SlidersHorizontal size={22}/><strong>Belum ada hasil yang sesuai</strong><p>Coba ubah kata pencarian atau pilih tab status lain.</p></div>}</div>
        <div className="n5-pagination"><span>{anime.total} judul · Halaman {anime.current_page} dari {anime.last_page || 1}</span><div>{anime.prev_page_url && <Link href={anime.prev_page_url}>← Sebelumnya</Link>}{anime.next_page_url && <Link href={anime.next_page_url}>Berikutnya →</Link>}</div></div>
        <div className="n5-help"><Archive size={18}/><p><strong>Arsip bukan hapus permanen.</strong> Rating, favorit, dan watchlist pengguna tetap tersimpan. Setelah perubahan besar pada katalog, jalankan <Link href="/admin/models">rebuild model rekomendasi</Link>.</p></div>
        {genreModalOpen && <CreateGenreModal onClose={() => setGenreModalOpen(false)} onCreated={(name) => { setGenreModalOpen(false); setGenreToast(`Genre "${name}" berhasil ditambahkan. Sekarang tersedia di form anime.`); }}/>}
    </AdminLayout>;
}
