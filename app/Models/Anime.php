<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class Anime extends Model
{
    use SoftDeletes;
    protected $table = 'anime';
    protected $guarded = ['id'];
    protected $casts = ['is_published'=>'boolean','is_adult'=>'boolean','published_at'=>'datetime','start_date'=>'date','end_date'=>'date','community_rating'=>'float','external_score'=>'float'];
    public function getRouteKeyName(): string { return 'slug'; }
    public function genres() { return $this->belongsToMany(Genre::class, 'anime_genres'); }
    public function themes() { return $this->belongsToMany(Theme::class, 'anime_themes'); }
    public function studios() { return $this->belongsToMany(Studio::class, 'anime_studios'); }
    public function ratings() { return $this->hasMany(UserRating::class); }
    public function scopePublicVisible(Builder $query): Builder {
        return $query->where('is_published', true)->where('is_adult', false)
            ->whereIn('audience_rating', ['GENERAL', 'TEEN']);
    }
}
