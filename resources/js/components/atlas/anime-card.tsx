import { Link } from '@inertiajs/react';
import React from 'react';
import type { Anime } from './types';
import RatingSource from './rating-source';
export default function AnimeCard({ anime, index, score, compact=false, personalRating=null, showMyRating=false }:{ anime:Anime;index?:number;score?:number;compact?:boolean;personalRating?:number|null;showMyRating?:boolean }) {
    return <Link href={`/anime/${anime.slug}`} className={`anime-card ${compact?'anime-card-compact':''}`}>
        <div className="anime-poster">
            {anime.cover_url?<img src={anime.cover_url} alt={`Poster ${anime.title_romaji}`} loading="lazy"/>:<div className="poster-fallback"><span>NOCTURNE</span><span className="fallback-orb"/><strong>{anime.title_romaji}</strong></div>}
            {index!==undefined && <span className="card-index">{String(index+1).padStart(2,'0')}</span>}
            <span className="poster-open" aria-hidden="true">↗</span>
        </div>
        <div className="anime-meta"><div className="anime-meta-top"><span>{anime.season_year||'—'} · {anime.format||'ANIME'}</span></div>
            <h3>{anime.title_romaji}</h3><p>{(anime.genres||[]).slice(0,2).map(g=>g.name).join(' · ')||'Discover something new'}</p>
            <RatingSource anime={anime}/>
            {showMyRating && <div className={`nux-my-rating ${personalRating == null ? 'nux-my-rating--none' : ''}`}><span>Rating saya</span><strong>{personalRating == null ? 'Belum dinilai' : `${personalRating}/10 · Sudah dinilai`}</strong></div>}
            {score!==undefined && <div className="score-bar"><span style={{width:`${Math.round(score*100)}%`}}/><small>Match {Math.round(score*100)} / 100</small></div>}
        </div>
    </Link>;
}
