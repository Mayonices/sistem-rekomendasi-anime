import React from 'react';
import { Head, Link } from '@inertiajs/react';
import AdminLayout from '@/layouts/AdminLayout';
import '../../../css/nocturne-research-results-v20.css';

type MetricKey = 'precision_at_k' | 'recall_at_k' | 'ndcg_at_k' | 'coverage_at_k';
type Metrics = Record<MetricKey, number | null>;
type MethodMetrics = Metrics & {
    mae: number | null; rmse: number | null; evaluated_users: number | null;
};
type WeightRow = Metrics & { cf_weight: number | null; cbf_weight?: number | null };
type ComparisonRow = Metrics & { name: string };
type Report = {
    dataset_type: 'SYNTHETIC_ONLY';
    notice: string;
    availability: { v16: string; v18: string; v19: string };
    dataset: null | {
        seed: string; fingerprint: string; created_at: string | null;
        users: number; anime: number; ratings: number; ratings_per_user: number;
        density: number | null; covered_items: number;
        train_ratings: number; test_ratings: number;
    };
    holdout: null | {
        top_k: number; threshold: number;
        methods: Record<string, MethodMetrics>;
        users_with_relevant_test: number;
        users_without_relevant_test: number;
    };
    weight_experiment: null | {
        created_at: string | null; fold_count: number; top_k: number;
        selected: WeightRow; baseline: WeightRow; results: WeightRow[];
    };
    hyperparameter_experiment: null | {
        created_at: string | null; fold_count: number; evaluated_configurations: number;
        selected: { cf_weight: number; neighbors_k: number; min_common_ratings: number; shrinkage_lambda: number | null };
        top_k_sensitivity: {
            top_k: number; baseline: Metrics; v18: Metrics; v19: Metrics;
        }[];
        notes: string[];
    };
    validation_comparison: null | { reference_top_k: number; rows: ComparisonRow[] };
    methodology: Record<string, string>;
};
type Props = { report: Report };

const labels: Record<MetricKey, string> = {
    precision_at_k: 'Precision@10',
    recall_at_k: 'Recall@10',
    ndcg_at_k: 'NDCG@10',
    coverage_at_k: 'Coverage@10',
};
const choices: MetricKey[] = ['ndcg_at_k', 'precision_at_k', 'recall_at_k', 'coverage_at_k'];
const names: Record<string, string> = {
    ubcf: 'User-Based CF',
    cbf: 'Content-Based',
    hybrid: 'Hybrid',
    popularity: 'Popularity',
};
const format = (v: number | null | undefined) => v == null || !Number.isFinite(v) ? '—' : v.toFixed(4);
const percent = (v: number | null | undefined) => v == null || !Number.isFinite(v) ? '—' : `${(v * 100).toFixed(2)}%`;
const progress = (v: number | null | undefined) => `${Math.max(0, Math.min(100, (v ?? 0) * 100))}%`;
const date = (d: string | null | undefined) => d ? new Date(d).toLocaleString('id-ID') : '—';
const statusText: Record<string, string> = {
    ready: 'Siap', missing: 'Belum ada', outdated: 'Tidak cocok', invalid: 'Tidak valid',
};

function Histogram({ rows, metric }: { rows: ComparisonRow[]; metric: MetricKey }) {
    return <div className="nr20-bars">
        {rows.map(row => <div key={row.name} className="nr20-barrow">
            <span className="nr20-barlabel">{row.name}</span>
            <div className="nr20-track"><span style={{ width: progress(row[metric]) }} /></div>
            <b>{metric === 'ndcg_at_k' ? format(row[metric]) : percent(row[metric])}</b>
        </div>)}
    </div>;
}

export default function ResearchResultsV20({ report }: Props) {
    const [metric, setMetric] = React.useState<MetricKey>('ndcg_at_k');
    const dataset = report.dataset;
    const holdout = report.holdout;
    const validation = report.validation_comparison;
    const v18 = report.weight_experiment;
    const v19 = report.hyperparameter_experiment;
    const methods = holdout?.methods ?? {};
    const methodRows: ComparisonRow[] = Object.entries(methods).map(([method, values]) => ({
        name: names[method] ?? method, ...values,
    }));
    const baseline = validation?.rows.find(row => row.name === 'Baseline 60:40');
    const last = validation?.rows[validation.rows.length - 1];
    const ndcgDifference = baseline?.ndcg_at_k != null && last?.ndcg_at_k != null
        ? last.ndcg_at_k - baseline.ndcg_at_k : null;
    const ndcgRelative = ndcgDifference != null && baseline?.ndcg_at_k && baseline.ndcg_at_k !== 0
        ? (ndcgDifference / baseline.ndcg_at_k) * 100 : null;
    const hasAny = !!dataset;

    return <AdminLayout title="Ringkasan penelitian">
        <Head title="Research Results v20 · NOCTURNE" />
        <main className="nr20-page">
            <header className="nr20-top">
                <div>
                    <p className="nr20-kicker">ADMIN / RESEARCH RESULTS / V20</p>
                    <h1>Research <em>results.</em></h1>
                    <p>Ringkasan eksperimen rekomendasi anime. Menggabungkan snapshot v16, v18, dan v19 tanpa memproses ulang data atau mengubah konfigurasi produksi.</p>
                </div>
                <div className="nr20-links">
                    <Link href="/admin/research/simulation">Dataset v16</Link>
                    <Link href="/admin/research/hybrid-weights">Bobot v18</Link>
                    <Link href="/admin/research/hyperparameters">Parameter v19</Link>
                    <Link href="/admin/research">Evaluasi utama</Link>
                </div>
            </header>

            <section className="nr20-warning" role="note">
                <div><span className="nr20-warning-label">SYNTHETIC ONLY · VALIDATION / EXPLORATION</span><strong>Data simulasi ≠ data responden nyata.</strong></div>
                <p>Hasil v16 berasal dari TEST yang sudah pernah ditinjau; v18 dan v19 berasal dari validasi internal pada TRAIN. Karena keduanya menggunakan pembagian data berbeda, angka-angkanya tidak digabungkan menjadi satu klaim performa.</p>
            </section>

            <section className="nr20-panel nr20-source">
                <div className="nr20-section-head"><div><p className="nr20-kicker">REPORT SOURCES</p><h2>Status snapshot penelitian</h2></div><span className="nr20-fingerprint">{dataset ? `Fingerprint ${dataset.fingerprint.slice(0, 12)}…` : 'Belum ada snapshot'}</span></div>
                <div className="nr20-sources">
                    {([['v16', 'Dataset & evaluasi awal', '/admin/research/simulation'], ['v18', 'Validasi bobot Hybrid', '/admin/research/hybrid-weights'], ['v19', 'Validasi hyperparameter', '/admin/research/hyperparameters']] as const).map(([version, label, url]) => <Link key={version} href={url} className={`nr20-source-item nr20-${report.availability[version]}`}>
                        <span className="nr20-source-version">{version.toUpperCase()}</span>
                        <span className="nr20-source-description">{label}</span>
                        <span className="nr20-source-state">{statusText[report.availability[version]] ?? 'Tidak dikenal'}</span>
                    </Link>)}
                </div>
                {report.availability.v18 === 'outdated' || report.availability.v19 === 'outdated' || report.availability.v16 === 'invalid'
                    ? <p className="nr20-inline-warning">Ada snapshot tidak cocok atau tidak valid. Buat ulang eksperimen dari v16 → v18 → v19 pada dataset yang sama. Hasil lama sengaja tidak ditampilkan sebagai hasil terbaru.</p> : null}
                {!hasAny && <p className="nr20-empty">Belum ditemukan laporan v16 untuk akun Admin ini. <Link href="/admin/research/simulation">Buat simulasi v16 terlebih dahulu.</Link></p>}
            </section>

            {dataset && <>
                <section className="nr20-panel">
                    <div className="nr20-section-head"><div><p className="nr20-kicker">DATASET PROVENANCE</p><h2>Gambaran dataset sintetis</h2><p>Seed {dataset.seed} · Dibuat {date(dataset.created_at)}</p></div><span className="nr20-pill">SIMULASI</span></div>
                    <div className="nr20-kpis">
                        <div><span>Dummy User</span><strong>{dataset.users}</strong></div>
                        <div><span>Anime</span><strong>{dataset.anime}</strong></div>
                        <div><span>Rating sintetis</span><strong>{dataset.ratings}</strong></div>
                        <div><span>Kepadatan</span><strong>{percent(dataset.density)}</strong></div>
                    </div>
                    <div className="nr20-split-caption"><span>Outer TRAIN <b>{dataset.train_ratings}</b></span><span>TEST disisihkan <b>{dataset.test_ratings}</b></span></div>
                    <div className="nr20-split" role="img" aria-label={`TRAIN ${dataset.train_ratings}, TEST ${dataset.test_ratings}`}>
                        <div style={{ width: `${dataset.ratings ? dataset.train_ratings / dataset.ratings * 100 : 0}%` }}/>
                    </div>
                    <p className="nr20-detail">{dataset.covered_items} dari {dataset.anime} anime tercakup dalam snapshot. Data dan angka merupakan hasil simulasi, bukan hasil interaksi akun asli.</p>
                </section>

                <section className="nr20-panel">
                    <div className="nr20-section-head"><div><p className="nr20-kicker">V16 · OUTER TEST (PREVIOUSLY INSPECTED)</p><h2>Perbandingan empat metode</h2><p>Evaluasi awal Top-{holdout?.top_k ?? 10}; ambang relevansi ≥{holdout?.threshold ?? 8}. Ini bukan TEST independen baru.</p></div></div>
                    {holdout ? <>
                        <div className="nr20-tabbar" aria-label="Pilih metrik perbandingan metode">
                            {choices.map(k => <button type="button" key={k} className={metric === k ? 'nr20-active' : ''} onClick={() => setMetric(k)} aria-pressed={metric === k}>{labels[k]}</button>)}
                        </div>
                        <Histogram rows={methodRows} metric={metric} />
                        <div className="nr20-table-wrap"><table><thead><tr><th>Metode</th><th>Precision@10</th><th>Recall@10</th><th>NDCG@10</th><th>Coverage@10</th><th>MAE</th><th>RMSE</th></tr></thead><tbody>{Object.entries(methods).map(([key, m]) => <tr key={key}><th>{names[key] ?? key}</th><td>{percent(m.precision_at_k)}</td><td>{percent(m.recall_at_k)}</td><td>{format(m.ndcg_at_k)}</td><td>{percent(m.coverage_at_k)}</td><td>{format(m.mae)}</td><td>{format(m.rmse)}</td></tr>)}</tbody></table></div>
                        <p className="nr20-detail">MAE/RMSE hanya dihitung untuk prediksi rating UBCF berskala 1–10. Angka ranking Hybrid/CBF bukan prediksi rating eksplisit.</p>
                        <p className="nr20-detail">User dengan label TEST relevan: {holdout.users_with_relevant_test}; tanpa label relevan: {holdout.users_without_relevant_test}.</p>
                    </> : <p className="nr20-empty">Evaluasi v16 tidak tersedia pada snapshot ini.</p>}
                </section>

                <section className="nr20-panel">
                    <div className="nr20-section-head"><div><p className="nr20-kicker">V18 + V19 · SAME INNER VALIDATION</p><h2>Perkembangan konfigurasi Hybrid</h2><p>Ketiga konfigurasi pada grafik ini diperiksa di fold validasi yang sama; berbeda dari pengujian v16 di atas.</p></div></div>
                    {validation?.rows.length ? <>
                        <div className="nr20-gain">
                            <div><span>NDCG@10 · baseline</span><strong>{format(baseline?.ndcg_at_k)}</strong></div>
                            <div><span>NDCG@10 · konfigurasi terakhir</span><strong>{format(last?.ndcg_at_k)}</strong></div>
                            <div><span>Perubahan relatif</span><strong>{ndcgRelative == null ? '—' : `${ndcgRelative >= 0 ? '+' : ''}${ndcgRelative.toFixed(2)}%`}</strong></div>
                        </div>
                        <Histogram rows={validation.rows} metric="ndcg_at_k" />
                        <div className="nr20-table-wrap"><table><thead><tr><th>Konfigurasi</th><th>Precision@10</th><th>Recall@10</th><th>NDCG@10</th><th>Coverage@10</th></tr></thead><tbody>{validation.rows.map(r => <tr key={r.name}><th>{r.name}</th><td>{percent(r.precision_at_k)}</td><td>{percent(r.recall_at_k)}</td><td>{format(r.ndcg_at_k)}</td><td>{percent(r.coverage_at_k)}</td></tr>)}</tbody></table></div>
                        <p className="nr20-detail">Peningkatan pada data yang digunakan memilih parameter dapat bersifat optimistis. Belum membuktikan performa terbaik pada responden nyata.</p>
                    </> : <p className="nr20-empty">Jalankan eksperimen bobot v18 dan hyperparameter v19 pada snapshot v16 ini untuk menampilkan perbandingan.</p>}
                </section>

                <section className="nr20-grid-two">
                    <div className="nr20-panel">
                        <div className="nr20-section-head"><div><p className="nr20-kicker">V18 · WEIGHT SWEEP</p><h2>Bobot dasar terpilih</h2></div></div>
                        {v18 ? <>
                            <div className="nr20-big-weight"><strong>{((v18.selected.cf_weight ?? 0) * 100).toFixed(0)}<small>% CF</small></strong><b>/</b><strong>{((1 - (v18.selected.cf_weight ?? 0)) * 100).toFixed(0)}<small>% CBF</small></strong></div>
                            <p>{v18.fold_count} fold validasi · Bobot adaptif tergantung jumlah rating dan dukungan tetangga.</p>
                            <details className="nr20-details"><summary>Lihat semua bobot dan NDCG@10</summary><div className="nr20-table-wrap"><table><thead><tr><th>CF : CBF</th><th>NDCG@10</th></tr></thead><tbody>{v18.results.map((r, i) => <tr key={i}><th>{((r.cf_weight ?? 0) * 100).toFixed(0)}:{((r.cbf_weight ?? 1 - (r.cf_weight ?? 0)) * 100).toFixed(0)}</th><td>{format(r.ndcg_at_k)}</td></tr>)}</tbody></table></div></details>
                        </> : <p className="nr20-empty">Hasil v18 belum tersedia atau tidak cocok.</p>}
                    </div>
                    <div className="nr20-panel">
                        <div className="nr20-section-head"><div><p className="nr20-kicker">V19 · STAGED SEARCH</p><h2>Parameter UBCF terpilih</h2></div></div>
                        {v19 ? <>
                            <div className="nr20-parameters">
                                <div><span>neighbors_k</span><strong>{v19.selected.neighbors_k}</strong></div>
                                <div><span>min_common_ratings</span><strong>{v19.selected.min_common_ratings}</strong></div>
                                <div><span>shrinkage_lambda</span><strong>{v19.selected.shrinkage_lambda ?? '—'}</strong></div>
                                <div><span>Konfigurasi dievaluasi</span><strong>{v19.evaluated_configurations}</strong></div>
                            </div>
                            <p>{v19.fold_count} inner holdout · Pencarian parameter bertahap (bukan seluruh kombinasi).</p>
                        </> : <p className="nr20-empty">Hasil v19 belum tersedia atau tidak cocok.</p>}
                    </div>
                </section>

                {v19 && <section className="nr20-panel">
                    <div className="nr20-section-head"><div><p className="nr20-kicker">TOP-K SENSITIVITY</p><h2>Sensitivitas panjang rekomendasi</h2><p>Untuk setiap K, bandingkan baseline, v18 dan v19 pada K yang sama. Jangan memilih K hanya dari NDCG@20 yang lebih tinggi daripada NDCG@5.</p></div></div>
                    <div className="nr20-table-wrap"><table><thead><tr><th>Top-K</th><th>NDCG Baseline</th><th>NDCG v18</th><th>NDCG v19</th><th>Recall v19</th><th>Coverage v19</th></tr></thead><tbody>{v19.top_k_sensitivity.map(row => <tr key={row.top_k}><th>{row.top_k}</th><td>{format(row.baseline.ndcg_at_k)}</td><td>{format(row.v18.ndcg_at_k)}</td><td>{format(row.v19.ndcg_at_k)}</td><td>{percent(row.v19.recall_at_k)}</td><td>{percent(row.v19.coverage_at_k)}</td></tr>)}</tbody></table></div>
                </section>}

                <section className="nr20-panel nr20-export">
                    <div><p className="nr20-kicker">RESEARCH OUTPUTS</p><h2>Ekspor ringkasan eksperimen</h2><p>Ekspor berisi angka dan ringkasan metode, bukan baris rating mentah. Setiap berkas diberi penanda dataset sintetis.</p></div>
                    <div className="nr20-export-links"><a href="/admin/research/results/json">Unduh JSON</a><a href="/admin/research/results/csv">Unduh CSV</a><a href="/admin/research/results/markdown">Ringkasan Markdown</a><button type="button" onClick={() => window.print()}>Cetak / PDF</button></div>
                </section>
            </>}
            <section className="nr20-panel nr20-methods">
                <p className="nr20-kicker">INTERPRETATION NOTES</p>
                <h2>Batasan dan cara membaca hasil</h2>
                <ul>{Object.entries(report.methodology).map(([key, value]) => <li key={key}>{value}</li>)}</ul>
                <div className="nr20-real-link"><span><strong>Data responden nyata</strong><small>Tidak digabung dengan eksperimen sintetis v16–v19.</small></span><Link href="/admin/research/real-cohort">Evaluasi responden v21</Link><Link href="/admin/research">Buka evaluasi riset utama</Link></div>
            </section>
        </main>
    </AdminLayout>;
}
