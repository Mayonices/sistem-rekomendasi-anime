import React from 'react';
import type { Recommendation } from './types';

/**
 * Kalimat di sini hanya mendeskripsikan data yang benar-benar tersedia pada
 * baris recommendations. Tidak merekonstruksi proses matematika atau menyebut
 * anime tetangga tertentu tanpa bukti yang disimpan engine.
 */
export function recommendationOrigin(source: string): string {
    switch (source) {
        case 'hybrid': return 'Rekomendasi personal';
        case 'collaborative': return 'Berdasarkan pola penilaian';
        case 'content': return 'Berdasarkan kesamaan konten';
        case 'popular': return 'Pilihan dari katalog';
        default: return 'Pilihan anime';
    }
}

export default function RecommendationWhy({ row, compact = false }: { row: Recommendation; compact?: boolean }) {
    const source = row.recommendation_source;
    const reason = row.reason_json;
    const matchedGenres = Array.isArray(reason?.matched_genres)
        ? reason.matched_genres.filter((item): item is string => typeof item === 'string' && item.trim().length > 0).slice(0, 3)
        : [];
    const neighborSupport = Number(reason?.neighbor_support ?? 0);
    const hasNeighborSupport = Number.isFinite(neighborSupport) && neighborSupport > 0;

    let explanation: string;
    switch (source) {
        case 'hybrid':
            explanation = 'Dipilih dengan menggabungkan kemiripan isi anime dan pola rating pengguna. Besar kontribusi masing-masing dapat berbeda.';
            break;
        case 'collaborative':
            explanation = 'Diurutkan dari pola rating pengguna lain yang mempunyai kesamaan penilaian dengan akun Anda.';
            break;
        case 'content':
            explanation = 'Diurutkan berdasarkan kesamaan informasi anime dengan profil selera akun Anda.';
            break;
        case 'popular':
            explanation = 'Ditampilkan sebagai pilihan katalog, bukan hasil personalisasi berdasarkan rating Anda.';
            break;
        default:
            explanation = 'Judul tersedia di katalog. Asal pemeringkatannya belum dapat dijelaskan dari data saat ini.';
    }

    const hasPersonalSource = source === 'hybrid' || source === 'collaborative' || source === 'content';

    return (
        <section className={`nx13-why${compact ? ' nx13-why--compact' : ''}`} aria-label={`Alasan pemilihan ${row.anime?.title_romaji ?? 'anime'}`}>
            <div className="nx13-why-header">
                <span>Mengapa anime ini muncul?</span>
                <span className={`nx13-why-source${source === 'popular' ? ' nx13-why-source--catalog' : ''}`}>
                    {recommendationOrigin(source)}
                </span>
            </div>
            <p>{explanation}</p>
            {hasPersonalSource && matchedGenres.length > 0 && (
                <div className="nx13-matched">
                    <span>Genre yang berkaitan dengan profil selera</span>
                    <div>{matchedGenres.map((genre) => <span key={genre}>{genre}</span>)}</div>
                </div>
            )}
            {!compact && (source === 'hybrid' || source === 'collaborative') && hasNeighborSupport && (
                <p className="nx13-why-footnote">Ada dukungan penilaian dari {Math.trunc(neighborSupport)} pengguna pembanding untuk judul ini.</p>
            )}
        </section>
    );
}
