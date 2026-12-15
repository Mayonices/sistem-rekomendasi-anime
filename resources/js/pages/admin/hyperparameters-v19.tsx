import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AdminLayout from '@/layouts/AdminLayout';
import '../../../css/nocturne-research.css';
import '../../../css/nocturne-hybrid-v18.css';
import '../../../css/nocturne-hyperparams-v19.css';

type Metric = {
    precision_at_k: number | null;
    recall_at_k: number | null;
    ndcg_at_k: number | null;
    coverage_at_k: number | null;
    evaluated_user_folds: number;
    ubcf_ranking_user_folds_with_candidates: number;
    validation_folds: number;
};
type Entry = Metric & { value: number };
type Stage = {
    parameter: string;
    label: string;
    previous_value: number;
    selected_value: number;
    selected: Entry;
    results: Entry[];
};
type Comparison = {
    original_60_40_or_snapshot: Metric;
    v18_weight_only: Metric;
    v19_staged_tuned: Metric;
};
type TopSensitivity = { top_k: number; original: Metric; v18_weight_only: Metric; tuned: Metric };
type Report = {
    created_at: string;
    source_seed: string;
    source_users: number;
    source_anime: number;
    source_ratings: number;
    frozen_v18_cf_weight: number;
    outer_split: { train_ratings: number; reserved_test_ratings: number };
    experiment: {
        selection_metric: string;
        reference_top_k: number;
        fold_count: number;
        fold_stats: { fold: number; train_ratings: number; validation_ratings: number; validation_users: number }[];
        original_configuration: Record<string, number>;
        selected_configuration: Record<string, number>;
        frozen_v18_cf_weight: number;
        stages: Stage[];
        comparison_at_10: Comparison;
        top_k_sensitivity: TopSensitivity[];
        evaluated_configurations: number;
        notes: string[];
    };
    warning: string;
};
type Props = {
    source: null | { seed: string; summary: { users: number; anime: number; ratings: number }; split: { train_ratings: number; test_ratings: number }; fingerprint: string };
    v18: null | { base_cf_weight: number; selected_ndcg_at_k: number | null };
    report: Report | null;
    outdated: boolean;
};

const root = '/admin/research/hyperparameters';
const dec = (n: number | null | undefined) => n == null ? 'N/A' : n.toFixed(4);
const pct = (n: number | null | undefined) => n == null ? 'N/A' : `${(n * 100).toFixed(2)}%`;
const scoreWidth = (n: number | null) => `${Math.max(0, Math.min(100, (n ?? 0) * 100))}%`;
const paramLabel = (n: number) => n.toLocaleString('id-ID');

export default function HyperparametersV19({ source, v18, report, outdated }: Props) {
    const form = useForm({});
    const [metric, setMetric] = React.useState<'ndcg_at_k' | 'precision_at_k' | 'recall_at_k'>('ndcg_at_k');
    const data = report?.experiment;
    const oldMetric = data?.comparison_at_10.original_60_40_or_snapshot;
    const tunedMetric = data?.comparison_at_10.v19_staged_tuned;
    const gain = oldMetric?.ndcg_at_k != null && tunedMetric?.ndcg_at_k != null
        ? tunedMetric.ndcg_at_k - oldMetric.ndcg_at_k : null;

    return <AdminLayout title="Eksperimen hyperparameter">
        <Head title="Hyperparameter Experiment v19 · NOCTURNE" />
        <main className="n8-research nw18 nh19">
            <header className="n8-heading">
                <div>
                    <p className="noct-kicker">ADMIN / RESEARCH LAB / V19</p>
                    <h1>Eksperimen <em>hyperparameter.</em></h1>
                    <p>Menguji dukungan tetangga UBCF dan sensitivitas Top-K dengan data validasi sintetis, tanpa memodifikasi model online.</p>
                </div>
                <div className="nw18-toplinks">
                    <Link href="/admin/research/simulation" className="n8-outline">Dataset v16</Link>
                    <Link href="/admin/research/hybrid-weights" className="n8-outline">Bobot v18</Link>
                    <Link href="/admin/research/results" className="n8-outline">Hasil riset v20</Link>
                    <Link href="/admin/research" className="n8-outline">Evaluasi riset</Link>
                </div>
            </header>

            <section className="nw18-panel nw18-explain">
                <p className="nw18-eyebrow">OFFLINE RESEARCH / VALIDATION ONLY</p>
                <h2>Eksperimen bertahap, bukan pencarian acak.</h2>
                <p>Bobot dasar Hybrid diambil dari hasil v18 dan dibekukan. v19 memilih jumlah tetangga, minimum rating bersama, serta shrinkage berdasarkan NDCG@10 pada tiga fold validasi di dalam TRAIN v16. Data TEST tidak diakses untuk pemilihan.</p>
                <div className="nw18-steps">
                    <span>TRAIN v16</span><i>→</i><span>Bobot v18</span><i>→</i><span>Neighbor K</span><i>→</i><span>Rating bersama</span><i>→</i><span>Shrinkage</span><i>→</i><span>Top-K</span>
                </div>
            </section>

            <section className="nw18-panel">
                <div className="nw18-heading">
                    <div><p className="nw18-eyebrow">SOURCE SNAPSHOT</p><h2>Kesiapan eksperimen</h2></div>
                    {source && <span className="nw18-tag">Seed {source.seed}</span>}
                </div>
                {!source ? <>
                    <p>Belum ada dataset sintetis v16. Buat dataset sebelum menjalankan eksperimen.</p>
                    <Link href="/admin/research/simulation" className="nw18-button">Buka Synthetic Research Lab</Link>
                </> : <>
                    <div className="nw18-kpis">
                        <div><span>Dummy User</span><strong>{source.summary?.users ?? '—'}</strong></div>
                        <div><span>Anime</span><strong>{source.summary?.anime ?? '—'}</strong></div>
                        <div><span>Rating sintetis</span><strong>{source.summary?.ratings ?? '—'}</strong></div>
                        <div><span>Outer TRAIN</span><strong>{source.split?.train_ratings ?? '—'}</strong></div>
                        <div><span>TEST disisihkan</span><strong>{source.split?.test_ratings ?? '—'}</strong></div>
                    </div>
                    {v18 ? <p className="nh19-ready">Bobot v18 tersedia: CF {(v18.base_cf_weight * 100).toFixed(0)}% / CBF {((1 - v18.base_cf_weight) * 100).toFixed(0)}%. Nilai ini tidak diubah selama eksperimen v19.</p>
                        : <p className="nw18-warning">Laporan v18 belum tersedia atau tidak cocok dengan snapshot v16. Buka halaman v18 dan jalankan eksperimen bobot terlebih dahulu.</p>}
                    <form className="nw18-form" onSubmit={event => { event.preventDefault(); if (!form.processing) form.post(root, { preserveScroll: true }); }}>
                        <div>
                            <h3>Jalankan eksperimen v19</h3>
                            <p>6 pilihan tetangga, 4 pilihan minimum rating bersama, 5 pilihan shrinkage, dan sensitivitas K=5,10,15,20. Semua diuji dengan split VALIDASI yang sama.</p>
                        </div>
                        <button type="submit" disabled={!v18 || form.processing}>{form.processing ? 'Menjalankan eksperimen…' : report ? 'Jalankan ulang' : 'Jalankan eksperimen'}</button>
                    </form>
                    {outdated && <p className="nw18-warning">Laporan v19 sebelumnya berasal dari snapshot atau bobot v18 yang berbeda. Jalankan ulang agar hasil tetap konsisten.</p>}
                    {Object.entries(form.errors).map(([key, error]) => <p className="nw18-error" role="alert" key={key}>{String(error)}</p>)}
                    <p className="nw18-fine">Tidak membutuhkan queue worker. Tidak melakukan migration atau mengubah tabel user_ratings, recommendations, maupun konfigurasi produksi.</p>
                </>}
            </section>

            {report && data && oldMetric && tunedMetric && <>
                <section className="nw18-panel">
                    <div className="nw18-heading">
                        <div><p className="nw18-eyebrow">SELECTION RESULT</p><h2>Parameter terpilih pada validasi</h2><p>{new Date(report.created_at).toLocaleString('id-ID')} · {data.fold_count} inner holdout · {data.evaluated_configurations} konfigurasi evaluasi</p></div>
                        <div className="nw18-downloads"><a href={`${root}/csv`}>Export CSV</a><a href={`${root}/report`}>Export JSON</a></div>
                    </div>
                    <div className="nh19-hero">
                        <div><span>Jumlah tetangga</span><strong>{data.selected_configuration.neighbors_k}</strong><small>neighbors_k</small></div>
                        <div><span>Min. rating bersama</span><strong>{data.selected_configuration.min_common_ratings}</strong><small>min_common_ratings</small></div>
                        <div><span>Shrinkage lambda</span><strong>{paramLabel(data.selected_configuration.shrinkage_lambda)}</strong><small>shrinkage_lambda</small></div>
                        <div><span>Bobot CF dasar</span><strong>{(data.frozen_v18_cf_weight * 100).toFixed(0)}%</strong><small>dibekukan dari v18</small></div>
                    </div>
                    <div className="nh19-summary">
                        <div><span>NDCG@10 — baseline</span><strong>{dec(oldMetric.ndcg_at_k)}</strong></div>
                        <div><span>NDCG@10 — v19</span><strong>{dec(tunedMetric.ndcg_at_k)}</strong></div>
                        <div><span>Selisih terhadap baseline</span><strong>{gain == null ? 'N/A' : `${gain >= 0 ? '+' : ''}${gain.toFixed(4)}`}</strong></div>
                    </div>
                </section>

                <section className="nw18-panel">
                    <div className="nw18-heading"><div><h2>Hasil tiga tahap pemilihan parameter</h2><p>Parameter berikutnya diuji setelah nilai dari tahap sebelumnya dipilih. Grafik menggunakan NDCG@10.</p></div></div>
                    {data.stages.map((stage, index) => <div key={stage.parameter} className="nh19-stage">
                        <div className="nh19-stage-head">
                            <div><span className="nw18-eyebrow">TAHAP {index + 1}</span><h3>{stage.label}</h3></div>
                            <div className="nh19-stage-selected">Terpilih <strong>{paramLabel(stage.selected_value)}</strong></div>
                        </div>
                        <div className="nh19-chart">
                            {stage.results.map(row => <div className="nh19-barrow" key={row.value}>
                                <span className="nh19-axis">{paramLabel(row.value)}</span>
                                <div className="nw18-track"><div className={`nw18-fill ${row.value === stage.selected_value ? 'nw18-fill-selected' : ''}`} style={{ width: scoreWidth(row.ndcg_at_k) }} /></div>
                                <strong>{dec(row.ndcg_at_k)}</strong>
                                {row.value === stage.selected_value && <span className="nw18-best">Terpilih</span>}
                            </div>)}
                        </div>
                        <div className="nw18-overflow">
                            <table><thead><tr><th>Nilai</th><th>Precision@10</th><th>Recall@10</th><th>NDCG@10</th><th>Coverage@10</th><th>UBCF user-fold dengan kandidat</th></tr></thead><tbody>
                                {stage.results.map(r => <tr key={r.value} className={r.value === stage.selected_value ? 'nw18-active' : ''}><th>{paramLabel(r.value)}</th><td>{pct(r.precision_at_k)}</td><td>{pct(r.recall_at_k)}</td><td>{dec(r.ndcg_at_k)}</td><td>{pct(r.coverage_at_k)}</td><td>{r.ubcf_ranking_user_folds_with_candidates}</td></tr>)}
                            </tbody></table>
                        </div>
                    </div>)}
                </section>

                <section className="nw18-panel">
                    <div className="nw18-heading"><div><h2>Perbandingan konfigurasi pada NDCG@10</h2><p>Baseline asli, bobot hasil v18 saja, dan parameter bertahap hasil v19.</p></div></div>
                    <div className="nw18-overflow"><table><thead><tr><th>Konfigurasi</th><th>Precision</th><th>Recall</th><th>NDCG</th><th>Coverage</th><th>User-fold relevan</th></tr></thead><tbody>
                        {([
                            ['Awal v16 (baseline)', data.comparison_at_10.original_60_40_or_snapshot],
                            ['Bobot v18 saja', data.comparison_at_10.v18_weight_only],
                            ['Bobot v18 + parameter v19', data.comparison_at_10.v19_staged_tuned],
                        ] as [string, Metric][]).map(([name, m], i) => <tr key={name} className={i === 2 ? 'nw18-active' : ''}><th>{name}</th><td>{pct(m.precision_at_k)}</td><td>{pct(m.recall_at_k)}</td><td>{dec(m.ndcg_at_k)}</td><td>{pct(m.coverage_at_k)}</td><td>{m.evaluated_user_folds}</td></tr>)}
                    </tbody></table></div>
                </section>

                <section className="nw18-panel">
                    <div className="nw18-heading"><div><h2>Sensitivitas terhadap Top-K</h2><p>K=5, 10, 15, 20 dibandingkan untuk konfigurasi yang sama; jangan memilih Top-K hanya berdasarkan NDCG lintas nilai K.</p></div><label className="nh19-metric">Metrik <select value={metric} onChange={e => setMetric(e.target.value as typeof metric)}><option value="ndcg_at_k">NDCG@K</option><option value="precision_at_k">Precision@K</option><option value="recall_at_k">Recall@K</option></select></label></div>
                    <div className="nh19-sensitivity">
                        {data.top_k_sensitivity.map(row => <div className="nh19-sensitivity-row" key={row.top_k}>
                            <h3>K = {row.top_k}</h3>
                            {([
                                ['Baseline', row.original, 'base'],
                                ['Bobot v18', row.v18_weight_only, 'v18'],
                                ['Parameter v19', row.tuned, 'tuned'],
                            ] as [string, Metric, string][]).map(([label, m, kind]) => <div className="nh19-barrow" key={kind}>
                                <span className="nh19-legend">{label}</span>
                                <div className="nw18-track"><div className={`nh19-fill nh19-fill-${kind}`} style={{ width: scoreWidth(m[metric]) }} /></div>
                                <strong>{dec(m[metric])}</strong>
                            </div>)}
                        </div>)}
                    </div>
                    <div className="nw18-overflow"><table><thead><tr><th>Top-K</th><th>Baseline NDCG</th><th>v18 NDCG</th><th>v19 NDCG</th><th>v19 Precision</th><th>v19 Recall</th><th>v19 Coverage</th></tr></thead><tbody>
                        {data.top_k_sensitivity.map(row => <tr key={row.top_k} className={row.top_k === 10 ? 'nw18-active' : ''}><th>@{row.top_k}</th><td>{dec(row.original.ndcg_at_k)}</td><td>{dec(row.v18_weight_only.ndcg_at_k)}</td><td>{dec(row.tuned.ndcg_at_k)}</td><td>{pct(row.tuned.precision_at_k)}</td><td>{pct(row.tuned.recall_at_k)}</td><td>{pct(row.tuned.coverage_at_k)}</td></tr>)}
                    </tbody></table></div>
                </section>

                <section className="nw18-panel">
                    <h2>Protokol dan keterbatasan</h2>
                    <div className="nw18-kpis">
                        <div><span>Outer TRAIN</span><strong>{report.outer_split.train_ratings}</strong></div>
                        <div><span>TEST dicadangkan</span><strong>{report.outer_split.reserved_test_ratings}</strong></div>
                        <div><span>Validasi internal</span><strong>{data.fold_count}</strong></div>
                        <div><span>Ambang relevansi</span><strong>≥8</strong></div>
                    </div>
                    <p className="nw18-warning">{report.warning}</p>
                    <ul className="nw18-notes">{data.notes.map(note => <li key={note}>{note}</li>)}</ul>
                </section>
            </>}
        </main>
    </AdminLayout>;
}
