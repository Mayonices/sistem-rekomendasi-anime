import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AdminLayout from '@/layouts/AdminLayout';
import '../../../css/nocturne-research.css';
import '../../../css/nocturne-hybrid-v18.css';

type Score = {
    base_cf_weight: number;
    cbf_base_weight: number;
    precision_at_k: number | null;
    recall_at_k: number | null;
    ndcg_at_k: number | null;
    coverage_at_k: number | null;
    ndcg_fold_std: number | null;
    evaluated_user_folds: number;
    validation_folds: number;
};
type Report = {
    type: string;
    created_at: string;
    source_seed: string;
    source_fingerprint: string;
    source_users: number;
    source_anime: number;
    source_ratings: number;
    outer_split: { train_ratings: number; reserved_test_ratings: number };
    sweep: {
        selection_metric: string;
        top_k: number;
        relevance_threshold: number;
        fold_count: number;
        inner_split_ratio: number;
        fold_stats: { fold: number; train_ratings: number; validation_ratings: number; validation_users: number }[];
        results: Score[];
        selected: Score;
        baseline: Score;
        notes: string[];
    };
    warning: string;
};
type Source = {
    seed: string;
    fingerprint: string;
    created_at: string;
    summary: { users: number; anime: number; ratings: number };
    split: { train_ratings: number; test_ratings: number };
    baseline: { ndcg_at_k: number | null } | null;
};
type Props = { source: Source | null; report: Report | null; outdated: boolean };

const root = '/admin/research/hybrid-weights';
const asPercent = (n: number | null | undefined) => n == null ? 'N/A' : `${(n * 100).toFixed(2)}%`;
const asDecimal = (n: number | null | undefined) => n == null ? 'N/A' : n.toFixed(4);

export default function HybridWeightsV18({ source, report, outdated }: Props) {
    const form = useForm({});
    const [showAll, setShowAll] = React.useState(true);
    const [sortMetric, setSortMetric] = React.useState<'base_cf_weight' | 'ndcg_at_k'>('base_cf_weight');
    const rows = React.useMemo(() => {
        const data = [...(report?.sweep.results ?? [])];
        if (sortMetric === 'ndcg_at_k') {
            return data.sort((a,b) => (b.ndcg_at_k ?? -1) - (a.ndcg_at_k ?? -1) || a.base_cf_weight - b.base_cf_weight);
        }
        return data.sort((a,b) => a.base_cf_weight - b.base_cf_weight);
    }, [report, sortMetric]);
    const selected = report?.sweep.selected;
    const baseline = report?.sweep.baseline;
    const delta = selected?.ndcg_at_k != null && baseline?.ndcg_at_k != null
        ? (selected.ndcg_at_k - baseline.ndcg_at_k) * 100 : null;
    return <AdminLayout title="Eksperimen bobot Hybrid">
        <Head title="Eksperimen bobot Hybrid · NOCTURNE" />
        <main className="n8-research nw18">
            <header className="n8-heading">
                <div>
                    <p className="noct-kicker">ADMIN / RESEARCH LAB / V18</p>
                    <h1>Eksperimen <em>bobot Hybrid.</em></h1>
                    <p>Menguji 11 kombinasi bobot dasar CF/CBF dengan data validasi sintetis, tanpa mengubah model produksi.</p>
                </div>
                <div className="nw18-toplinks">
                    <Link className="n8-outline" href="/admin/research/simulation">Dataset v16</Link>
                    <Link className="n8-outline" href="/admin/research/hyperparameters">Parameter v19</Link>
                    <Link href="/admin/research/results" className="n8-outline">Hasil riset v20</Link>
                    <Link className="n8-outline" href="/admin/research">Evaluasi riset</Link>
                </div>
            </header>
            <section className="nw18-panel nw18-explain">
                <p className="nw18-eyebrow">ISOLATED EXPERIMENT / SYNTHETIC ONLY</p>
                <h2>TRAIN digunakan untuk memilih bobot. TEST tetap disisihkan.</h2>
                <p>Eksperimen ini membagi ulang bagian TRAIN v16 menjadi sub-TRAIN dan VALIDASI. Label TEST v16 tidak disentuh saat pemilihan bobot. Karena TEST v16 sebelumnya sudah pernah ditinjau, jangan menyebutnya pengujian final independen.</p>
                <div className="nw18-steps" aria-label="Tahap eksperimen">
                    <span>Dataset v16</span><i>→</i><span>Outer TRAIN</span><i>→</i><span>Inner validation</span><i>→</i><span>Bobot terpilih</span>
                </div>
            </section>
            {!source ? <section className="nw18-panel">
                <h2>Dataset sintetis belum tersedia</h2>
                <p>Jalankan simulasi v16 terlebih dahulu untuk menyiapkan data rating sintetis. Eksperimen tidak mengakses rating User asli.</p>
                <Link className="nw18-button" href="/admin/research/simulation">Buka Synthetic Research Lab</Link>
            </section> : <>
                <section className="nw18-panel">
                    <div className="nw18-heading"><div><p className="nw18-eyebrow">SOURCE DATASET</p><h2>Snapshot simulasi v16</h2></div><span className="nw18-tag">Seed {source.seed}</span></div>
                    <div className="nw18-kpis">
                        <div><span>Dummy User</span><strong>{source.summary?.users ?? '—'}</strong></div>
                        <div><span>Anime</span><strong>{source.summary?.anime ?? '—'}</strong></div>
                        <div><span>Total rating</span><strong>{source.summary?.ratings ?? '—'}</strong></div>
                        <div><span>TRAIN tersedia</span><strong>{source.split?.train_ratings ?? '—'}</strong></div>
                        <div><span>TEST disisihkan</span><strong>{source.split?.test_ratings ?? '—'}</strong></div>
                    </div>
                    <form onSubmit={e=>{e.preventDefault();if(!form.processing)form.post(root,{preserveScroll:true});}} className="nw18-form">
                        <div><h3>Jalankan pencarian bobot</h3><p>Bobot UBCF 0%, 10%, 20% ... 100%. Top-K 10, relevansi ≥8, inner holdout 25%, hingga 3 fold. Parameter CF lainnya tetap mengikuti snapshot v16.</p></div>
                        <button type="submit" disabled={form.processing}>{form.processing ? 'Menghitung validasi…' : report ? 'Ulangi eksperimen' : 'Jalankan eksperimen'}</button>
                    </form>
                    {outdated && <p className="nw18-warning">Laporan sebelumnya berasal dari snapshot berbeda. Jalankan ulang eksperimen pada dataset v16 saat ini.</p>}
                    {Object.entries(form.errors).map(([k, v]) => <p key={k} role="alert" className="nw18-error">{String(v)}</p>)}
                    <p className="nw18-fine">Proses dilakukan di server Laravel. Tidak ada migration, pengubahan bobot online, job antrean, atau penulisan tabel rating.</p>
                </section>
            </>}
            {report && selected && baseline && <>
                <section className="nw18-panel">
                    <div className="nw18-heading"><div><p className="nw18-eyebrow">VALIDATION RESULTS</p><h2>Hasil pemilihan bobot</h2><p>{new Date(report.created_at).toLocaleString('id-ID')} · {report.sweep.fold_count} inner fold · {report.sweep.top_k} rekomendasi per User</p></div><div className="nw18-downloads"><a href={`${root}/csv`}>Export CSV</a><a href={`${root}/report`}>Export JSON</a></div></div>
                    <div className="nw18-selected">
                        <div><span className="nw18-eyebrow">BOBOT DIPILIH DARI VALIDASI</span><strong>CF {(selected.base_cf_weight*100).toFixed(0)}% <small>/</small> CBF {(selected.cbf_base_weight*100).toFixed(0)}%</strong><p>Bobot dasar, bukan proporsi aktual untuk setiap kandidat.</p></div>
                        <div><span>NDCG@10</span><strong>{asDecimal(selected.ndcg_at_k)}</strong><p>Baseline 60:40 → {asDecimal(baseline.ndcg_at_k)}</p></div>
                        <div><span>Selisih dari baseline</span><strong>{delta == null ? 'N/A' : `${delta>=0?'+':''}${delta.toFixed(2)} poin`}</strong><p>Perubahan pada metrik validasi, bukan peningkatan kualitas yang sudah terbukti pada data nyata.</p></div>
                    </div>
                </section>
                <section className="nw18-panel">
                    <div className="nw18-heading"><div><h2>Perbandingan 11 bobot</h2><p>Panjang batang menunjukkan NDCG pada skala 0–1. Baris terpilih diberi penanda.</p></div><button type="button" className="nw18-quiet" onClick={()=>setShowAll(old=>!old)}>{showAll ? 'Ringkas grafik' : 'Tampilkan semua bobot'}</button></div>
                    <div className="nw18-chart">
                        {(showAll ? report.sweep.results : report.sweep.results.filter(r=>r.base_cf_weight===0 || r.base_cf_weight===0.6 || r.base_cf_weight===1 || r.base_cf_weight===selected.base_cf_weight)).map(r=><div className="nw18-barrow" key={r.base_cf_weight}>
                            <span className="nw18-weight">{(r.base_cf_weight*100).toFixed(0)}:{(r.cbf_base_weight*100).toFixed(0)}</span>
                            <div className="nw18-track"><div className={r.base_cf_weight===selected.base_cf_weight?'nw18-fill nw18-fill-selected':'nw18-fill'} style={{width:`${Math.max(0,Math.min(100,(r.ndcg_at_k ?? 0)*100))}%`}} /></div>
                            <span className="nw18-val">{asDecimal(r.ndcg_at_k)}</span>
                            {r.base_cf_weight===selected.base_cf_weight && <span className="nw18-best">Terpilih</span>}
                        </div>)}
                    </div>
                    <div className="nw18-heading nw18-table-heading"><h3>Detail evaluasi</h3><label>Urutkan <select value={sortMetric} onChange={e=>setSortMetric(e.target.value as 'base_cf_weight'|'ndcg_at_k')}><option value="base_cf_weight">Bobot CF</option><option value="ndcg_at_k">NDCG tertinggi</option></select></label></div>
                    <div className="nw18-overflow"><table><thead><tr><th>CF / CBF</th><th>Precision@10</th><th>Recall@10</th><th>NDCG@10</th><th>Coverage@10</th><th>Std. NDCG</th><th>User-fold relevan</th></tr></thead><tbody>{rows.map(r=><tr key={r.base_cf_weight} className={r.base_cf_weight===selected.base_cf_weight?'nw18-active':''}><th>{(r.base_cf_weight*100).toFixed(0)}% / {(r.cbf_base_weight*100).toFixed(0)}% {r.base_cf_weight===selected.base_cf_weight&&<span className="nw18-best">Terpilih</span>}</th><td>{asPercent(r.precision_at_k)}</td><td>{asPercent(r.recall_at_k)}</td><td>{asDecimal(r.ndcg_at_k)}</td><td>{asPercent(r.coverage_at_k)}</td><td>{asDecimal(r.ndcg_fold_std)}</td><td>{r.evaluated_user_folds}</td></tr>)}</tbody></table></div>
                </section>
                <section className="nw18-panel">
                    <h2>Protokol & batasan eksperimen</h2>
                    <div className="nw18-kpis"><div><span>Outer TRAIN</span><strong>{report.outer_split.train_ratings}</strong></div><div><span>TEST tidak dipakai</span><strong>{report.outer_split.reserved_test_ratings}</strong></div><div><span>Inner folds</span><strong>{report.sweep.fold_count}</strong></div><div><span>Ambang relevansi</span><strong>≥{report.sweep.relevance_threshold}</strong></div></div>
                    <div className="nw18-overflow"><table><thead><tr><th>Fold</th><th>Sub-TRAIN</th><th>VALIDASI</th><th>User validasi</th></tr></thead><tbody>{report.sweep.fold_stats.map(f=><tr key={f.fold}><th>{f.fold}</th><td>{f.train_ratings}</td><td>{f.validation_ratings}</td><td>{f.validation_users}</td></tr>)}</tbody></table></div>
                    <p className="nw18-warning">{report.warning}</p>
                    <ul className="nw18-notes">{report.sweep.notes.map(note=><li key={note}>{note}</li>)}</ul>
                </section>
            </>}
        </main>
    </AdminLayout>;
}
