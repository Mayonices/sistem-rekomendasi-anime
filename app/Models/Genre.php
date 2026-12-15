<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Genre extends Model { public $timestamps = false; protected $guarded=['id']; public function anime() { return $this->belongsToMany(Anime::class, 'anime_genres'); } }
