import React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import AdminLayout from '@/layouts/AdminLayout';
import '../../../css/nocturne-real-cohort-v21.css';

type Candidate = {id: number; rating_count: number; eligible: boolean};
type Method = {precision_at_k:number|null;recall_at_k:number|null;ndcg_at_k:number|null;coverage_at_k:number|null;mae:number|null;rmse:number|null;ranking_users_evaluated:number};
type Report = {
    type:string;created_at:string; top_k:number;relevance_threshold:number;
    cohort:{users_with_ratings:number;catalog_items:number;rating_count:number;rated_items:number;density:number;min_ratings_per_user:number;max_ratings_per_user:number;eligible_holdout_users:number;rating_histogram:Record<string,number>;warnings:string[]};
    split:{train_ratings:number;test_ratings:number;users_with_test:number;users_train_only:number};
    evaluation:{method_metrics:Record<string,Method>;summary:{users_with_relevant_test:number;users_without_relevant_test:number};warnings:string[]};
    warnings:string[];
};
const url='/admin/research/real-cohort';
const number=(n:number|null|undefined)=>n==null?'—':n.toFixed(4);
const percent=(n:number|null|undefined)=>n==null?'—':`${(n*100).toFixed(2)}%`;
const methodName:Record<string,string>={ubcf:'User-Based CF',cbf:'Content-Based',hybrid:'Hybrid',popularity:'Popularity'};
export default function RealCohortV21({candidates,candidate_overflow,catalog_count,report,results_available}:{candidates:Candidate[];candidate_overflow:boolean;catalog_count:number;report:Report|null;results_available:boolean}) {
    const form=useForm({participant_ids:[] as number[], confirmed_real:false,confirmed_consent:false,seed:'2026',top_k:10,threshold:8});
    const eligible=candidates.filter(c=>c.eligible);
    const selection=form.data.participant_ids;
    const toggle=(id:number)=>form.setData('participant_ids',selection.includes(id)?selection.filter(x=>x!==id):[...selection,id]);
    const ready=selection.length>=2&&form.data.confirmed_real&&form.data.confirmed_consent&&!candidate_overflow&&!form.processing;
    const metrics=report?.evaluation?.method_metrics??{};
    const maxDist=report?Math.max(1,...Object.values(report.cohort.rating_histogram)):1;
    return <AdminLayout title="Evaluasi kohort responden">
        <Head title="Kohort responden · NOCTURNE"/>
        <main className="nrc21">
            <header className="nrc21-head"><div><p className="nrc21-kicker">NOCTURNE / ADMIN / RESEARCH</p><h1>Evaluasi <em>responden.</em></h1><p>Jalankan evaluasi offline pada kelompok akun yang telah Anda verifikasi sendiri sebagai responden nyata.</p></div><div className="nrc21-nav">{results_available&&<Link href="/admin/research/results">Dashboard riset v20</Link>}<Link href="/admin/research">Evaluasi riset utama</Link></div></header>
            <section className="nrc21-notice"><strong>Validasi responden tidak dapat dilakukan otomatis.</strong><p>Database lama mungkin masih berisi akun demo/seeder. Centang hanya ID User yang Anda ketahui benar-benar responden dan telah menyetujui penggunaan rating untuk penelitian. Jangan menyertakan dummy User. Sistem ini tidak meminta nama maupun email.</p><p>Penilaian setiap responden harus berasal dari pengalaman mereka sendiri, bukan dibuat oleh Admin.</p></section>
            <section className="nrc21-panel">
                <div className="nrc21-rowhead"><div><p className="nrc21-kicker">STEP 01 / PILIH KOHORT</p><h2>Akun User yang memiliki rating valid</h2><p>Hanya ID internal dan jumlah rating yang ditampilkan. Batas kelayakan holdout: minimal lima rating.</p></div><span className="nrc21-pill">{catalog_count} anime publik</span></div>
                <div className="nrc21-stats"><div><small>Akun dengan rating</small><b>{candidates.length}{candidate_overflow?'+':''}</b></div><div><small>Akun memenuhi syarat</small><b>{eligible.length}</b></div><div><small>Dipilih</small><b>{selection.length}</b></div></div>
                {candidate_overflow&&<p className="nrc21-error">Lebih dari 250 akun ditemukan. Evaluasi via UI dinonaktifkan sampai tersedia pagination/batch yang aman.</p>}
                {eligible.length===0&&<p className="nrc21-empty">Belum ada akun User dengan minimal 5 rating. Minta responden memberikan rating melalui Rating Center.</p>}
                <div className="nrc21-selection-actions"><button type="button" onClick={()=>form.setData('participant_ids',[])}>Kosongkan pilihan</button><span>Pilih akun satu per satu setelah memverifikasi bahwa akun bukan data demo.</span></div>
                <div className="nrc21-candidates">{candidates.map(c=><label key={c.id} className={`nrc21-candidate ${!c.eligible?'nrc21-disabled':''}`}><input type="checkbox" disabled={!c.eligible||candidate_overflow} checked={selection.includes(c.id)} onChange={()=>toggle(c.id)}/><span><strong>User ID {c.id}</strong><small>{c.rating_count} rating · {c.eligible?'Memenuhi minimum data':'Belum memenuhi minimum'}</small></span></label>)}</div>
            </section>
            <form className="nrc21-panel" onSubmit={e=>{e.preventDefault();if(ready)form.post(url,{preserveScroll:true});}}>
                <div className="nrc21-rowhead"><div><p className="nrc21-kicker">STEP 02 / EVALUASI OFFLINE</p><h2>Konfigurasi pengujian</h2><p>Model UBCF, CBF, Hybrid dan Popularity menggunakan TRAIN saja. TEST hanya untuk pengukuran.</p></div></div>
                <div className="nrc21-formgrid"><label>Seed pembagian data<input required value={form.data.seed} maxLength={40} onChange={e=>form.setData('seed',e.target.value)}/></label><label>Top-K<select value={form.data.top_k} onChange={e=>form.setData('top_k',Number(e.target.value))}>{[5,10,15,20].map(v=><option key={v} value={v}>{v}</option>)}</select></label><label>Ambang relevansi<select value={form.data.threshold} onChange={e=>form.setData('threshold',Number(e.target.value))}>{[7,8,9].map(v=><option key={v} value={v}>Rating ≥ {v}</option>)}</select></label><div className="nrc21-split"><span>Holdout per User</span><strong>80% TRAIN · 20% TEST (target)</strong><small>Rasio sebenarnya dapat berbeda demi mempertahankan dukungan data TRAIN.</small></div></div>
                <label className="nrc21-confirm"><input type="checkbox" checked={form.data.confirmed_real} onChange={e=>form.setData('confirmed_real',e.target.checked)}/><span>Saya sudah memeriksa bahwa akun yang dipilih merupakan responden nyata, bukan akun demo/seeder/sintetis.</span></label>
                <label className="nrc21-confirm"><input type="checkbox" checked={form.data.confirmed_consent} onChange={e=>form.setData('confirmed_consent',e.target.checked)}/><span>Saya memastikan responden menyetujui penggunaan rating mereka untuk analisis penelitian ini.</span></label>
                {Object.entries(form.errors).map(([key,value])=><p className="nrc21-error" key={key}>{value}</p>)}
                <div className="nrc21-submit"><button type="submit" disabled={!ready}>{form.processing?'Menghitung evaluasi…':'Jalankan evaluasi kohort'}</button><p>Hanya satu laporan agregat per Admin yang disimpan. Jika mengulang, laporan sebelumnya akan diganti. Unduh terlebih dahulu jika diperlukan.</p></div>
            </form>
            {report&&<>
                <section className="nrc21-panel"><div className="nrc21-rowhead"><div><p className="nrc21-kicker">STEP 03 / HASIL EKSPLORATIF</p><h2>Laporan kohort terakhir</h2><p>{new Date(report.created_at).toLocaleString('id-ID')} · Admin-declared cohort · Bukan bukti verifikasi otomatis</p></div><div className="nrc21-nav"><a href={`${url}/report`}>Ekspor JSON</a><a href={`${url}/csv`}>Ekspor CSV</a></div></div>
                <div className="nrc21-stats"><div><small>User dengan rating</small><b>{report.cohort.users_with_ratings}</b></div><div><small>Rating</small><b>{report.cohort.rating_count}</b></div><div><small>Kepadatan</small><b>{percent(report.cohort.density)}</b></div><div><small>TRAIN / TEST</small><b>{report.split.train_ratings} / {report.split.test_ratings}</b></div></div>
                <p>Anime tercakup: {report.cohort.rated_items}/{report.cohort.catalog_items} · User dengan label relevan TEST: {report.evaluation.summary.users_with_relevant_test} · Tanpa label relevan: {report.evaluation.summary.users_without_relevant_test}.</p>
                <div className="nrc21-tablewrap"><table><thead><tr><th>Metode</th><th>Precision@{report.top_k}</th><th>Recall@{report.top_k}</th><th>NDCG@{report.top_k}</th><th>Coverage@{report.top_k}</th><th>MAE</th><th>RMSE</th></tr></thead><tbody>{Object.entries(metrics).map(([method,m])=><tr key={method}><th>{methodName[method]??method}</th><td>{percent(m.precision_at_k)}</td><td>{percent(m.recall_at_k)}</td><td>{number(m.ndcg_at_k)}</td><td>{percent(m.coverage_at_k)}</td><td>{number(m.mae)}</td><td>{number(m.rmse)}</td></tr>)}</tbody></table></div>
                <p className="nrc21-muted">MAE/RMSE hanya didefinisikan untuk prediksi UBCF pada skala 1–10 dalam evaluator saat ini.</p>
            </section>
            <section className="nrc21-panel"><h2>Distribusi rating kohort</h2><div className="nrc21-bars">{Object.entries(report.cohort.rating_histogram).map(([rating,count])=><div className="nrc21-bar" key={rating}><span>{rating}</span><div><i style={{width:`${count/maxDist*100}%`}}/></div><b>{count}</b></div>)}</div></section>
            <section className="nrc21-panel"><h2>Batasan interpretasi</h2><ul>{report.warnings.map((message,i)=><li key={i}>{message}</li>)}</ul><p>Penggunaan berulang data TEST untuk pemilihan parameter dapat menimbulkan bias. Angka ini bukan pembanding langsung terhadap v16–v19 karena sumber dan protokol evaluasinya berbeda.</p></section>
            </>}
        </main>
    </AdminLayout>;
}
