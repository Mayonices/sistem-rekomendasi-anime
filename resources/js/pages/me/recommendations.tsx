import React, { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { ArrowRight, BarChart3, BookOpen, Compass, Info, SlidersHorizontal, Sparkles } from 'lucide-react';
import UserLayout from '@/layouts/UserLayout';
import useRecommendationRefreshV14 from '@/hooks/use-recommendation-refresh-v14';
import AnimeCard from '@/components/atlas/anime-card';
import RecommendationWhy from '@/components/atlas/recommendation-why';
import type { Recommendation } from '@/components/atlas/types';
import '../../../css/nocturne-upgrade-v5.css';
import '../../../css/nocturne-explainability-v13.css';

type Props = { recommendations: Recommendation[]; ratingCount: number; genreCount: number; refreshPending?: boolean };
const clamp = (value: number | null | undefined): number => Math.min(1, Math.max(0, Number(value ?? 0)));
const percentage = (value: number | null | undefined): string => `${(clamp(value) * 100).toFixed(1)}%`;

function ScoreDetail({ row }: { row: Recommendation }) {
    const source = {
        hybrid: 'Hybrid UBCF + CBF',
        collaborative: 'User-Based CF',
        content: 'Content-Based',
        popular: 'Popularitas katalog',
    }[row.recommendation_source] || row.recommendation_source;
    const reason = row.reason_json;
    return <div className="n5-reason">
        <div className="n5-reason-head"><span>{source}</span><strong>{percentage(row.final_score)}</strong></div>
        <p className="n5-reason-caption">Skor kecocokan untuk mengurutkan rekomendasi, bukan probabilitas.</p>
        <div className="n5-score"><span>Hybrid / final</span><strong>{Number(row.final_score).toFixed(4)}</strong><i style={{width:percentage(row.final_score)}}/></div>
        {row.cf_score != null && <div className="n5-score n5-score--cf"><span>User similarity (CF)</span><strong>{Number(row.cf_score).toFixed(4)}</strong><i style={{width:percentage(row.cf_score)}}/></div>}
        {row.cb_score != null && <div className="n5-score n5-score--cb"><span>Content similarity (CBF)</span><strong>{Number(row.cb_score).toFixed(4)}</strong><i style={{width:percentage(row.cb_score)}}/></div>}
        <div className="n5-reason-footer">
            <span>Bobot CF: {percentage(row.cf_weight)}</span>
            <span>Bobot CBF: {percentage(1 - row.cf_weight)}</span>
            {(reason?.neighbor_support ?? 0) > 0 && <span>{reason!.neighbor_support} tetangga mendukung</span>}
            {reason?.predicted_rating != null && <span>Prediksi rating CF: {Number(reason.predicted_rating).toFixed(1)}/10</span>}
        </div>
        {reason?.matched_genres?.length ? <p className="n5-matched">Genre terkait: {reason.matched_genres.join(', ')}</p> : null}
    </div>;
}

export default function Recommendations({ recommendations, ratingCount, genreCount, refreshPending = false }: Props) {
    const [showDetail, setShowDetail] = useState(false);
    const cold = ratingCount < 3;
    useRecommendationRefreshV14(refreshPending, 'recommendations');
    return <UserLayout title="Rekomendasi anime">
        <section className="n5-heading"><div><p className="noct-kicker">PERSONALISASI / HYBRID RECOMMENDER</p><h1>Rekomendasi <em>untuk Anda.</em></h1><p>Sistem memadukan kesamaan pola rating pengguna dan konten anime. Alasan setiap pilihan ditampilkan dengan jelas. Hasil personal dan pilihan katalog dibedakan berdasarkan sumbernya.</p></div><Link href="/anime" className="n5-outlined"><Compass size={16}/> Jelajahi anime</Link></section>
        <div className="n5-method"><div><Sparkles size={17}/><strong>Alasan yang jelas</strong><span>Setiap anime dijelaskan sesuai metode atau sumber yang benar-benar digunakan.</span></div><button type="button" onClick={()=>setShowDetail(old=>!old)}><BarChart3 size={17}/>{showDetail?'Sembunyikan rincian skor':'Tampilkan rincian skor'}</button></div>
        {refreshPending && <div className="n5-info" role="status"><Info size={20}/><div><strong>Rekomendasi sedang diperbarui</strong><p>Rating dan preferensi sudah tersimpan. Daftar akan diperbarui otomatis setelah pekerjaan selesai. Pastikan Laravel Queue Worker aktif.</p></div><button type="button" className="n5-outlined" onClick={()=>router.reload({only:['recommendations','refreshPending']})}>Muat ulang hasil</button></div>}
        {cold && <div className="n5-info"><Info size={20}/><div><strong>Profil rekomendasi sedang dibangun</strong><p>{genreCount===0?'Pilih genre favorit dan beri rating anime untuk mulai mempersonalisasi rekomendasi.':'Beri rating sedikitnya tiga anime untuk memperkuat komponen Collaborative Filtering.'}</p></div><Link href="/me">Atur preferensi <ArrowRight size={16}/></Link></div>}
        <div className="n5-recs-summary"><span><BookOpen size={16}/> {recommendations.length} pilihan tersedia</span><span><SlidersHorizontal size={16}/> Diurutkan berdasarkan skor akhir</span></div>
        {recommendations.length > 0 ? <div className="n5-rec-grid">{recommendations.map((row, index) => <article className="n5-rec-card" key={row.id}>
            <AnimeCard anime={row.anime} index={index}/>
            <RecommendationWhy row={row}/>
            {showDetail && <ScoreDetail row={row}/>}
            <button className="n5-dismiss" type="button" onClick={()=>router.post(`/anime/${row.anime.slug}/hide`,{}, { preserveScroll: true })}>Tidak tertarik dengan anime ini</button>
        </article>)}</div> : <div className="n5-empty"><Sparkles size={25}/><strong>Rekomendasi belum tersedia</strong><p>Lengkapi genre dan beri rating pada anime yang pernah ditonton. Jika semua anime sudah dinilai, tambahkan lebih banyak katalog.</p><Link href="/anime">Jelajahi katalog →</Link></div>}
        <div className="n5-help"><Info size={18}/><p>Skor akhir merupakan nilai pemeringkatan pada rentang 0–1. Angka tersebut bukan peluang pasti bahwa Anda menyukai anime. Perhitungan dapat berubah saat rating, genre, dan dataset diperbarui.</p></div>
    </UserLayout>;
}
