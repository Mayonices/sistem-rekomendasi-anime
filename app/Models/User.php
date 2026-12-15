<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable, SoftDeletes;

    protected $fillable = ['name','username','email','password','role','is_active','onboarding_status','bio','avatar_url'];
    protected $hidden = ['password','remember_token','two_factor_secret','two_factor_recovery_codes'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean','two_factor_secret'=>'encrypted','two_factor_recovery_codes'=>'encrypted:array','two_factor_confirmed_at'=>'datetime']; }
    public function ratings() { return $this->hasMany(UserRating::class); }
    public function recommendations() { return $this->hasMany(Recommendation::class); }
    public function genres() { return $this->belongsToMany(Genre::class, 'user_genre_preferences')->withPivot('preference_weight')->withTimestamps(); }
    public function isAdmin(): bool { return $this->role === 'admin' && (bool) $this->is_active; }
}
