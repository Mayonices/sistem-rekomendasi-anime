import React from 'react';
import type { Anime } from './types';
import '../../../css/nocturne-rating-v6.css';

type RatingFields = Pick<Anime, 'community_rating' | 'community_rating_count' | 'external_score'>;
type Variant = 'card' | 'detail';

const formatter = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export function ratingNumber(value: unknown): string | null {
    if (value === null || value === undefined || value === '') return null;
    const parsed = Number(value);
    return Number.isFinite(parsed) && parsed >= 0 && parsed <= 10 ? formatter.format(parsed) : null;
}

export function communitySnapshot(anime: RatingFields): { score: string | null; count: number } {
    const count = Number(anime.community_rating_count ?? 0);
    const parsed = Number.isFinite(count) && count > 0 ? Math.floor(count) : 0;
    const score = parsed > 0 ? ratingNumber(anime.community_rating) : null;
    return { score, count: parsed };
}

/**
 * Rating komunitas dan skor dataset TIDAK digabung.
 * Skor dataset hanya ditampilkan jika metadata external_score tersedia.
 */
export default function RatingSource({ anime, variant = 'card' }: { anime: RatingFields; variant?: Variant }) {
    const { score: communityScore, count } = communitySnapshot(anime);
    const datasetScore = ratingNumber(anime.external_score);
    const detail = variant === 'detail';

    return <div className={`nr6-ratings nr6-ratings--${variant}`} aria-label="Informasi skor anime">
        <div className="nr6-rating nr6-rating--community">
            <span className="nr6-label">Rating komunitas</span>
            <strong>{communityScore !== null ? `★ ${communityScore}/10` : 'Belum dinilai'}</strong>
            <small>{count > 0 ? `${count.toLocaleString('id-ID')} penilaian` : 'Belum ada penilaian pengguna'}</small>
        </div>
        <div className="nr6-rating nr6-rating--dataset">
            <span className="nr6-label">Skor dataset</span>
            <strong>{datasetScore !== null ? `${datasetScore}/10` : 'Tidak tersedia'}</strong>
            <small>{detail ? 'Dari metadata katalog, bukan rating pengguna' : 'Referensi eksternal'}</small>
        </div>
    </div>;
}
