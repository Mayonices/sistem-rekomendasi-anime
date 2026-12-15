<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Recommendation extends Model {
    public $timestamps=false;
    protected $guarded=['id'];
    protected $casts=['reason_json'=>'array','cf_score'=>'float','cb_score'=>'float','cf_weight'=>'float','final_score'=>'float','generated_at'=>'datetime'];
    public function anime() { return $this->belongsTo(Anime::class); }
    public function user() { return $this->belongsTo(User::class); }
}
