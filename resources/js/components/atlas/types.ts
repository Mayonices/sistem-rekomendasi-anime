export type Genre = { id:number; name:string; slug:string };
export type Anime = { id:number; slug:string; title_romaji:string; title_english?:string|null; synopsis?:string|null; cover_url?:string|null;
    banner_url?:string|null; season_year?:number|null; episodes?:number|null; format?:string; audience_rating?:string;
    community_rating?:number|null; community_rating_count?:number; external_score?:number|null; is_published?:boolean; is_adult?:boolean;
    genres?:Genre[]; themes?:Genre[]; studios?:Genre[] };
export type Pagination<T> = { data:T[]; current_page:number; last_page:number; total:number; prev_page_url:string|null; next_page_url:string|null };
export type Recommendation = { id:number; anime:Anime; rank_position:number; final_score:number; cf_score:number|null; cb_score:number|null; cf_weight:number;
    recommendation_source:string; reason_json?:{matched_genres?:string[];neighbor_support?:number;predicted_rating?:number|null}|null };
