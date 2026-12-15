import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { Activity, AlertTriangle, ArrowLeft, BarChart3, Database, ShieldCheck } from 'lucide-react';
import AdminLayout from '@/layouts/AdminLayout';
import '../../../css/nocturne-research.css';

type Metric = {
    precision_at_k: number | null;
    recall_at_k: number | null;
    ndcg_at_k: number | null;
    coverage_at_k: number | null;
    mae: number | null;
    rmse: number | null;
    predicted_test_ratings: number | null;
    ranking_users_with_candidates: number;
    ranking_users_evaluated: number;
};
type Report = {
    protocol: {
        label: string;
        created_at_utc: string;
        seed: string;
        top_k: number;
        relevance_threshold: number;
        actual_test_ratio: number;
        split_method: string;
        comparability_note: string;
    };
    summary: {
        catalog_items: number;
        train_users: number;
        test_users: number;
        train_ratings: number;
        test_ratings: number;
        users_with_relevant_test: number;
        users_without_relevant_test: number;
    };
    method_metrics: Record<string, Metric>;
    warnings: string[];
    notes: string[];
};
const methodInfo: Record<string, {title: string; description: string}> = {
    ubcf: {title: 'User-Based CF', description: 'Kemiripan Pearson + shrinkage'},
    cbf: {title: 'Content-Based', description: 'Profil konten dan cosine similarity'},
    hybrid: {title: 'Weighted Hybrid', description: 'Gabungan skor dengan bobot adaptif'},
    popularity: {title: 'Popularity', description: 'Baseline dari rating TRAIN'},
};
const percent = (value: number | null | undefined) => value == null ? 'N/A' : `${(value * 100).toFixed(2)}%`;
const decimal = (value: number | null | undefined) => value == null ? 'N/A' : value.toFixed(4);
const dateLabel = (value: string) => {
    const d = new Date(value);
    return Number.isNaN(d.getTime()) ? value : d.toLocaleString('id-ID');
};
function Bar({value, label}: {value: number | null | undefined; label: string}) {
    const safe = value == null ? 0 : Math.max(0, Math.min(1, value));
    return <div className="n8-bar-row" aria-label={`${label}: ${percent(value)}`}>
        <div className="n8-track"><div className="n8-fill" style={{width:`${safe * 100}%`}} /></div>
        <span className="n8-num">{percent(value)}</span>
    </div>;
}
export default function ResearchEvaluation({report}: {report: Report | null}) {
    const strategies = report ? ['ubcf', 'cbf', 'hybrid', 'popularity'].filter((id)=>report.method_metrics[id]) : [];
    const k = report?.protocol.top_k ?? 10;
    return <AdminLayout title="Evaluasi penelitian">
        <Head title="Evaluasi Penelitian · NOCTURNE" />
        <div className="n8-research">
            <div style={{marginBottom:16}}><Link href="/admin/research/simulation" className="n8-outline">Buka simulasi dataset sintetis</Link></div>
            <div className="n8-heading">
                <div>
                    <p className="noct-kicker">ADMIN CONSOLE / RESEARCH LAB</p>
                    <h1>Evaluasi <em>Hybrid.</em></h1>
                    <p>Bandingkan UBCF, CBF, Weighted Hybrid, dan baseline popularitas menggunakan train/test yang sama.</p>
                </div>
                <Link href="/admin/models" className="n8-outline"><ArrowLeft size={16}/> Kembali ke Model & Evaluasi</Link>
            </div>
            {!report ? <section className="n8-empty">
                <Database size={28}/>
                <h2>Belum ada laporan evaluasi v8C</h2>
                <p>Jalankan evaluasi offline dari terminal proyek Laravel, lalu simpan ringkasan agar terlihat pada halaman ini.</p>
                <pre>php artisan anime:research-evaluate-v8c --save</pre>
                <p className="n8-small">Perintah tidak mengubah data rating, hasil rekomendasi online, ataupun tabel evaluasi lama.</p>
            </section> : <>
                <div className="n8-reportstamp"><ShieldCheck size={16}/> Hasil eksperimen tersimpan · {dateLabel(report.protocol.created_at_utc)} · Seed {report.protocol.seed} · Top-{k}</div>
                <div className="n8-metrics">
                    <div className="n8-kpi"><span><Database size={18}/> Data TRAIN</span><strong>{report.summary.train_ratings}</strong><small>Rating yang dipakai menghitung model</small></div>
                    <div className="n8-kpi"><span><Activity size={18}/> Data TEST</span><strong>{report.summary.test_ratings}</strong><small>Rating yang disembunyikan dari model</small></div>
                    <div className="n8-kpi"><span><BarChart3 size={18}/> User TEST</span><strong>{report.summary.test_users}</strong><small>{report.summary.users_with_relevant_test} mempunyai rating relevan</small></div>
                    <div className="n8-kpi"><span><Database size={18}/> Anime publik</span><strong>{report.summary.catalog_items}</strong><small>Rasio TEST {percent(report.protocol.actual_test_ratio)}</small></div>
                </div>
                {report.warnings.length > 0 && <div className="n8-warning"><AlertTriangle size={19}/><div><strong>Perhatian saat menafsirkan hasil</strong>{report.warnings.map((warning,i)=><p key={i}>{warning}</p>)}</div></div>}
                <div className="n8-section-title"><div><p className="noct-kicker">SCORE COMPARISON</p><h2>Perbandingan metode</h2></div><span>Relevan jika rating TEST ≥ {report.protocol.relevance_threshold}</span></div>
                <div className="n8-chart-grid">
                    {strategies.map((method)=>{
                        const metric = report.method_metrics[method];
                        const info = methodInfo[method] ?? {title: method, description: ''};
                        return <section className={`n8-method n8-method--${method}`} key={method}>
                            <div className="n8-method-heading"><div><strong>{info.title}</strong><small>{info.description}</small></div>{method==='hybrid' && <span className="n8-chip">Metode penelitian</span>}</div>
                            <div className="n8-bar-label">Precision@{k}</div><Bar label={`Precision metode ${method}`} value={metric.precision_at_k}/>
                            <div className="n8-bar-label">Recall@{k}</div><Bar label={`Recall metode ${method}`} value={metric.recall_at_k}/>
                            <div className="n8-bar-label">NDCG@{k}</div><Bar label={`NDCG metode ${method}`} value={metric.ndcg_at_k}/>
                            <div className="n8-bar-label">Coverage@{k}</div><Bar label={`Coverage metode ${method}`} value={metric.coverage_at_k}/>
                        </section>;
                    })}
                </div>
                <div className="n8-section-title"><div><p className="noct-kicker">DETAILED METRICS</p><h2>Ringkasan pengukuran</h2></div></div>
                <div className="n8-table-wrap"><table className="n8-table"><thead><tr><th>Metode</th><th>Precision@{k}</th><th>Recall@{k}</th><th>NDCG@{k}</th><th>Coverage@{k}</th><th>MAE</th><th>RMSE</th></tr></thead><tbody>
                    {strategies.map(method=>{
                        const m = report.method_metrics[method];
                        return <tr key={method}><td><strong>{methodInfo[method]?.title ?? method}</strong></td><td>{percent(m.precision_at_k)}</td><td>{percent(m.recall_at_k)}</td><td>{percent(m.ndcg_at_k)}</td><td>{percent(m.coverage_at_k)}</td><td>{decimal(m.mae)}</td><td>{decimal(m.rmse)}</td></tr>;
                    })}
                </tbody></table></div>
                <div className="n8-notegrid">
                    <section className="n8-details"><h3>Protokol eksperimen</h3>
                        <dl>
                            <div><dt>Metode split</dt><dd>Deterministik per User (v8B)</dd></div>
                            <div><dt>TRAIN / TEST</dt><dd>{report.summary.train_ratings} / {report.summary.test_ratings}</dd></div>
                            <div><dt>Top-K</dt><dd>{k}</dd></div>
                            <div><dt>Ambang relevansi</dt><dd>Rating ≥ {report.protocol.relevance_threshold}</dd></div>
                            <div><dt>Skor error UBCF</dt><dd>{report.method_metrics.ubcf?.predicted_test_ratings ?? 0} dari {report.summary.test_ratings} TEST</dd></div>
                        </dl>
                    </section>
                    <section className="n8-details"><h3>Catatan interpretasi</h3><ul>{report.notes.map((note,i)=><li key={i}>{note}</li>)}</ul></section>
                </div>
                <p className="n8-footnote">Eksperimen offline ini terpisah dari <code>anime:evaluate</code> lama dan dari rekomendasi online. Sampel demo hanya untuk pengujian teknis, bukan bukti keunggulan algoritma.</p>
            </>}
        </div>
    </AdminLayout>;
}
