import React from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/layouts/AdminLayout';
import '../../../css/nocturne-research.css';
import '../../../css/nocturne-simulation-v16.css';

type Metrics = Record<string, number | null>;
type Batch = {
    type: string; created_at: string; seed: string; fingerprint: string;
    summary: {users:number; anime:number; ratings:number; ratings_per_user:number; density:number; covered_items:number; min_item_ratings:number; max_item_ratings:number};
    item_counts: Record<string,number>; distribution: Record<string,number>;
    profiles: {synthetic_user_id:string; favorite_genres:string[]}[];
    catalog: {id:number; title:string; genres:string[]}[];
    split: {train_ratings:number; test_ratings:number; users_with_test:number};
    evaluation: {method_metrics:Record<string,Metrics>; warnings:string[]} | null;
};
const url = '/admin/research/simulation';
const metrics = ['precision_at_k','recall_at_k','ndcg_at_k','coverage_at_k','mae','rmse'];
const fmt = (n:number|null|undefined) => n == null ? 'N/A' : n.toFixed(4);
export default function Simulation({batch,catalogCount}:{batch:Batch|null;catalogCount:number}) {
    const form = useForm({users:30,per_user:Math.max(5,Math.min(20,catalogCount-1)),seed:'2026'});
    const s = batch?.summary;
    const [deleting,setDeleting] = React.useState(false);
    const invalid = !Number.isInteger(form.data.users) || !Number.isInteger(form.data.per_user) || form.data.users<5 || form.data.users>100 || form.data.per_user<5 || form.data.per_user>100 || form.data.per_user>=catalogCount || form.data.users*form.data.per_user<catalogCount || catalogCount<6 || catalogCount>300 || !/^[A-Za-z0-9_-]{1,40}$/.test(form.data.seed);
    return <AdminLayout title="Simulasi dataset">
        <Head title="Simulasi sintetis · NOCTURNE"/>
        <main className="n8-research ns16">
            <header className="n8-heading"><div><p className="noct-kicker">ADMIN / RESEARCH LAB</p><h1>Simulasi <em>dataset.</em></h1><p>Uji metode rekomendasi dengan rating sintetis yang terpisah dari pengguna asli.</p></div><Link href="/admin/research/results" className="n8-outline">Hasil riset v20</Link>
                    <Link className="n8-outline" href="/admin/research">Kembali ke Evaluasi Riset</Link></header>
            <div className="ns16-actions" style={{marginBottom:16}}><Link href="/admin/research/hybrid-weights" className="n8-outline">Eksperimen bobot Hybrid (v18)</Link></div>
            <div className="ns16-notice"><strong>Data sintetis — bukan responden penelitian</strong><p>Akun SIM tidak bisa login. Simulasi tidak mengubah tabel users, user_ratings, skor komunitas, rekomendasi online, maupun laporan v8C. Preferensi sengaja digunakan untuk menghasilkan rating; hasil tidak membuktikan perilaku pengguna nyata.</p></div>
            <form className="ns16-panel" onSubmit={e=>{e.preventDefault(); if(!invalid && !deleting && !form.processing) form.post(url,{preserveScroll:true});}}>
                <h2>Konfigurasi simulasi</h2><p>{catalogCount} anime publik memenuhi filter katalog saat ini. Setiap anime mendapat minimal satu rating jika kapasitas mencukupi.</p>
                <div className="ns16-inputs">
                    <label>Dummy User<input type="number" min={5} max={100} required value={form.data.users||''} onChange={e=>form.setData('users',Number(e.target.value))}/></label>
                    <label>Rating per User<input type="number" min={5} max={Math.min(100,catalogCount-1)} required value={form.data.per_user||''} onChange={e=>form.setData('per_user',Number(e.target.value))}/></label>
                    <label>Seed (ulang eksperimen)<input required maxLength={40} value={form.data.seed} onChange={e=>form.setData('seed',e.target.value)}/></label>
                </div>
                <p className="ns16-estimate">Target: {(form.data.users*form.data.per_user).toLocaleString('id-ID')} rating sintetis {catalogCount>0 && <>· {(form.data.per_user/catalogCount*100).toFixed(1)}% kepadatan</>}</p>
                {invalid && <p className="ns16-error">Gunakan 6–300 anime, 5–100 User, 5–100 rating per User (kurang dari jumlah anime), dengan total rating minimal jumlah anime dan seed yang valid.</p>}
                {Object.entries(form.errors).map(([key,error])=><p className="ns16-error" key={key}>{error}</p>)}
                <div className="ns16-actions"><button type="submit" disabled={invalid||form.processing||deleting}>{form.processing?'Menjalankan simulasi…':batch?'Ganti simulasi & evaluasi':'Buat simulasi & evaluasi'}</button>{batch && <span>Simulasi lama milik Admin ini akan diganti. Unduh dahulu jika ingin menyimpannya.</span>}</div>
            </form>
            {batch && s && <>
                <section className="ns16-panel"><div className="ns16-heading"><div><h2>Hasil simulasi terakhir</h2><p>Seed {batch.seed} · {new Date(batch.created_at).toLocaleString('id-ID')} · SYNTHETIC ONLY</p></div><div className="ns16-actions"><a href={`${url}/ratings`}>CSV rating</a><a href={`${url}/report`}>JSON laporan</a></div></div>
                    <div className="ns16-kpis">{[['Dummy User',s.users],['Rating sintetis',s.ratings],['Kepadatan',`${(s.density*100).toFixed(2)}%`],['Anime terisi',`${s.covered_items}/${s.anime}`]].map(([label,value])=><div key={label}><span>{label}</span><strong>{value}</strong></div>)}</div>
                    <p>Rating per anime: minimum {s.min_item_ratings}, maksimum {s.max_item_ratings}. TRAIN {batch.split.train_ratings} · TEST {batch.split.test_ratings} · User TEST {batch.split.users_with_test}.</p>
                    <h3>Distribusi rating</h3><div className="ns16-bars">{Object.entries(batch.distribution).map(([rating,count])=><div key={rating}><span>{rating}</span><div className="ns16-track"><i style={{width:`${count/Math.max(1,...Object.values(batch.distribution))*100}%`}}/></div><span>{count}</span></div>)}</div>
                </section>
                <section className="ns16-panel"><h2>Evaluasi offline · Top-10</h2><p>Holdout per User 20% (target), relevansi rating ≥ 8. Preferensi genre sintetis membentuk data, sedangkan evaluator menggunakan rating TRAIN dan metadata. MAE/RMSE hanya UBCF.</p>
                    {batch.evaluation ? <><div className="ns16-overflow"><table><thead><tr>{['Metode','P@10','R@10','NDCG@10','Coverage@10','MAE','RMSE'].map(h=><th key={h}>{h}</th>)}</tr></thead><tbody>{Object.entries(batch.evaluation.method_metrics).map(([method,m])=><tr key={method}><th>{method.toUpperCase()}</th>{metrics.map(k=><td key={k}>{fmt(m[k])}</td>)}</tr>)}</tbody></table></div>{batch.evaluation.warnings.map((w,i)=><p key={i}>{w}</p>)}</>:<p>Tidak ada TEST yang layak dievaluasi.</p>}
                    <p>Hasil sintetis tidak boleh digabungkan dengan metrik responden nyata atau digunakan untuk menyatakan Hybrid lebih unggul pada pengguna nyata.</p>
                </section>
                <section className="ns16-panel"><h2>Profil dummy User</h2><p>Preferensi yang digunakan dalam generator, bukan identitas atau wawancara responden.</p><div className="ns16-overflow ns16-catalog"><table><thead><tr><th>ID simulasi</th><th>Genre favorit</th><th>Rating</th></tr></thead><tbody>{batch.profiles.map(p=><tr key={p.synthetic_user_id}><td>{p.synthetic_user_id}</td><td>{p.favorite_genres.join(', ')}</td><td>{s.ratings_per_user}</td></tr>)}</tbody></table></div></section>
                <section className="ns16-panel"><h2>Cakupan anime</h2><p>Snapshot katalog ketika simulasi dibuat, bukan jumlah rating komunitas.</p><div className="ns16-overflow ns16-catalog"><table><thead><tr><th>Judul anime</th><th>Genre</th><th>Rating sintetis</th></tr></thead><tbody>{batch.catalog.map(a=><tr key={a.id}><td>{a.title}</td><td>{a.genres.join(', ')||'—'}</td><td>{batch.item_counts[String(a.id)]||0}</td></tr>)}</tbody></table></div></section>
                <div className="ns16-actions"><button type="button" className="ns16-delete" disabled={deleting||form.processing} onClick={()=>{if(window.confirm('Hapus hanya simulasi sintetis terakhir? Data pengguna asli tidak berubah.')) {setDeleting(true);router.delete(url,{onFinish:()=>setDeleting(false)});}}}>Hapus simulasi</button><span>Hanya menghapus berkas simulasi milik Admin ini.</span></div>
            </>}
        </main>
    </AdminLayout>;
}
