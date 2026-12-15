import React from 'react';
import { Link } from '@inertiajs/react';
import { Activity, ArrowRight, ChartNoAxesCombined, Database, Film, Layers3, Users } from 'lucide-react';
import AdminLayout from '@/layouts/AdminLayout';

type Run = { id: number; model_version?: string; run_type: string; status: string; created_at?: string };
type Stats = { anime: number; published: number; users: number; ratings: number; recommendations: number };

export default function AdminDashboard({ stats, recentRuns }: { stats: Stats; recentRuns: Run[] }) {
    return <AdminLayout title="Overview sistem">
        <div className="noct-dashboard-intro"><div><p className="noct-kicker">ADMIN CONSOLE / OVERVIEW</p><h1>Console yang lebih <em>rapi.</em></h1><p>Kelola katalog, pantau aktivitas pengguna, dan evaluasi mesin rekomendasi dari satu dashboard administratif yang lebih fokus.</p></div><div className="noct-cta-row"><Link className="noct-cta" href="/admin/anime/create">Tambah anime <ArrowRight size={16}/></Link><Link className="atlas-button-ghost" href="/admin/models">Lihat model <span>↗</span></Link></div></div>
        <div className="noct-admin-banner"><div><p className="noct-kicker">MODEL OPERATIONS</p><h2>Hybrid recommendation engine</h2><p>Pantau User-Based Collaborative Filtering, Content-Based Filtering, dan Weighted Hybrid dengan visual yang lebih bersih.</p></div><Link href="/admin/models" className="noct-note-link">Buka monitoring <ArrowRight size={16}/></Link><div className="noct-engine-rings" aria-hidden="true"/></div>
        <div className="noct-stat-grid noct-stat-grid--admin">
            <Metric label="Total anime" value={stats.anime} icon={<Film size={19}/>} />
            <Metric label="Anime publik" value={stats.published} icon={<Layers3 size={19}/>} />
            <Metric label="Pengguna" value={stats.users} icon={<Users size={19}/>} />
            <Metric label="Total rating" value={stats.ratings} icon={<ChartNoAxesCombined size={19}/>} />
            <Metric label="Rekomendasi" value={stats.recommendations} icon={<Activity size={19}/>} />
        </div>
        <div className="noct-grid-2">
            <section className="noct-mini-panel"><h3>Operasi cepat</h3><p>Jalur singkat untuk tugas admin yang paling sering dilakukan.</p><div className="noct-list">
                <Link href="/admin/anime"><span>Kelola katalog anime</span><small>CRUD katalog</small></Link>
                <Link href="/admin/users"><span>Kelola pengguna</span><small>Status & role</small></Link>
                <Link href="/admin/import"><span>Import dataset</span><small>CSV / batch</small></Link>
                <Link href="/admin/models"><span>Evaluasi algoritma</span><small>Model & parameter</small></Link>
            </div></section>
            <section className="noct-mini-panel"><h3>Aktivitas model</h3><p>Riwayat eksekusi perhitungan dan evaluasi terakhir.</p><div className="noct-list">{recentRuns.length ? recentRuns.slice(0,4).map(run => <div key={run.id}><span>Run #{run.id} · {run.run_type}</span><small>{run.status}</small></div>) : <div><span>Belum ada proses model</span><small>Jalankan rebuild/evaluate</small></div>}</div></section>
        </div>
        <div className="noct-admin-columns">
            <section className="noct-admin-panel"><div className="noct-section-heading"><div><p className="noct-kicker">ACTIONS / MANAGEMENT</p><h2>Akses cepat</h2></div></div>
                <div className="noct-action-stack">
                    <Action label="Kelola katalog" description="Tambah, edit, dan arsipkan anime" url="/admin/anime" icon={<Film size={19}/>} />
                    <Action label="Kelola pengguna" description="Aktivasi dan nonaktifkan akun" url="/admin/users" icon={<Users size={19}/>} />
                    <Action label="Import dataset" description="Tambahkan katalog dari file CSV" url="/admin/import" icon={<Database size={19}/>} />
                    <Action label="Evaluasi algoritma" description="Konfigurasi parameter dan lihat hasil model" url="/admin/models" icon={<ChartNoAxesCombined size={19}/>} />
                </div>
            </section>
            <section className="noct-admin-panel"><div className="noct-section-heading"><div><p className="noct-kicker">RUNS / PIPELINE</p><h2>Aktivitas model</h2></div><Link href="/admin/models">Detail <ArrowRight size={16}/></Link></div>
                {recentRuns.length ? <div className="noct-runs-list">{recentRuns.map(run => <div className="noct-run" key={run.id}><div><strong>Model run #{run.id}</strong><small>{run.run_type}</small></div><span className={`noct-status noct-status--${run.status}`}>{run.status}</span></div>)}</div> : <div className="noct-empty">Belum ada proses model yang dijalankan.</div>}
                <div className="noct-admin-hint"><Activity size={16}/><p>Jalankan Laravel Queue Worker pada terminal terpisah untuk proses model melalui antarmuka.</p></div>
            </section>
        </div>
    </AdminLayout>;
}
function Metric({label,value,icon}:{label:string;value:number;icon:React.ReactNode}) {
    return <div className="noct-stat"><div className="noct-stat-icon">{icon}</div><p>{label}</p><strong>{Number(value).toLocaleString('id-ID')}</strong><span>Data dari MySQL</span></div>;
}
function Action({label,description,url,icon}:{label:string;description:string;url:string;icon:React.ReactNode}) {
    return <Link href={url} className="noct-action"><span className="noct-action-icon">{icon}</span><span><strong>{label}</strong><small>{description}</small></span><ArrowRight size={16}/></Link>;
}
