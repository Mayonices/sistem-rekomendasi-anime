import React, { FormEvent, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { ArchiveRestore, ArrowLeft, Archive, Search, ShieldCheck } from 'lucide-react';
import AdminLayout from '@/layouts/AdminLayout';
import type { Anime, Pagination } from '@/components/atlas/types';
import '../../../../css/nocturne-upgrade-v5.css';

type ArchivedAnime = Anime & { deleted_at?: string | null };
type Props = { anime: Pagination<ArchivedAnime>; filters?: { q?: string }; counts: { active: number; archived: number } };

export default function ArchivedAnimePage({ anime, filters, counts }: Props) {
    const [q, setQ] = useState(typeof filters?.q === 'string' ? filters.q : '');
    const [busyId, setBusyId] = useState<number | null>(null);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/anime/archived', { q }, { preserveState: true, replace: true });
    };
    const restore = (item: ArchivedAnime) => {
        if (!window.confirm(`Pulihkan "${item.title_romaji}" ke katalog aktif? Status publikasi sebelumnya akan dipertahankan.`)) return;
        setBusyId(item.id);
        router.post(`/admin/anime/archived/${item.id}/restore`, {}, {
            preserveScroll: true,
            onFinish: () => setBusyId(null),
        });
    };
    const fmt = (value?: string | null) => {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('id-ID', { year:'numeric', month:'short', day:'numeric' });
    };
    return <AdminLayout title="Arsip anime">
        <section className="n5-heading">
            <div><p className="noct-kicker">ADMIN / ARCHIVED LIBRARY</p><h1>Arsip <em>anime.</em></h1><p>Pulihkan anime yang pernah diarsipkan tanpa menghapus rating dan koleksi pengguna.</p></div>
            <Link href="/admin/anime" className="n5-outlined"><ArrowLeft size={17}/> Kembali ke katalog</Link>
        </section>
        <div className="n5-archive-banner"><div><Archive size={24}/><span><strong>{counts.archived.toLocaleString('id-ID')} anime diarsipkan</strong><small>{counts.active.toLocaleString('id-ID')} anime masih aktif</small></span></div><div><ShieldCheck size={18}/><span>Tidak ada hapus permanen pada halaman ini</span></div></div>
        <div className="n5-toolbar"><form onSubmit={submit} className="n5-search"><Search size={17}/><input aria-label="Cari anime yang diarsipkan" value={q} onChange={e=>setQ(e.target.value)} placeholder="Cari anime di arsip..."/><button type="submit">Cari</button></form></div>
        <div className="n5-table-wrap"><table className="n5-table"><thead><tr><th>Judul anime</th><th>Diarsipkan</th><th>Status sebelum arsip</th><th className="n5-right">Tindakan</th></tr></thead>
        <tbody>{anime.data.map(item => <tr key={item.id}><td><div className="n5-title-cell"><div className="n5-thumb">{item.cover_url ? <img src={item.cover_url} alt="" loading="lazy"/> : <Archive size={20}/>}</div><div><strong>{item.title_romaji}</strong><small>{(item.genres || []).map(g=>g.name).slice(0,3).join(' · ') || 'Tanpa genre'}</small></div></div></td><td>{fmt(item.deleted_at)}</td><td><span className={`n5-status n5-status--${item.is_published?'live':'draft'}`}>{item.is_published ? 'Published' : 'Draft'}</span></td><td><div className="n5-actions n5-actions--right"><button type="button" className="n5-restore" disabled={busyId===item.id} onClick={()=>restore(item)}><ArchiveRestore size={15}/>{busyId===item.id?'Memulihkan...':'Pulihkan'}</button></div></td></tr>)}</tbody></table>
        {anime.data.length===0 && <div className="n5-empty"><ArchiveRestore size={25}/><strong>Arsip kosong</strong><p>Tidak ada anime yang cocok atau belum ada anime yang diarsipkan.</p><Link href="/admin/anime">Lihat katalog aktif →</Link></div>}
        </div>
        <div className="n5-pagination"><span>{anime.total} judul · Halaman {anime.current_page} dari {anime.last_page || 1}</span><div>{anime.prev_page_url && <Link href={anime.prev_page_url}>← Sebelumnya</Link>}{anime.next_page_url && <Link href={anime.next_page_url}>Berikutnya →</Link>}</div></div>
        <div className="n5-help"><ShieldCheck size={18}/><p>Anime yang dipulihkan akan kembali menggunakan status publikasi sebelumnya. Apabila diterbitkan dan memenuhi batasan konten publik, anime kembali tampil di katalog. <Link href="/admin/models">Jalankan rebuild</Link> agar masuk perhitungan rekomendasi terbaru.</p></div>
    </AdminLayout>;
}
