<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['google_id', 'password', 'remember_token', 'api_token_hash', 'api_token_encrypted'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function healthProfile(): HasOne
    {
        // withDefault: view & service aman walau profil belum tersimpan.
        return $this->hasOne(HealthProfile::class)->withDefault([
            'target_sleep_hours' => 7.5,
            'target_steps' => 7000,
        ]);
    }

    public function dailyCheckins(): HasMany
    {
        return $this->hasMany(DailyCheckin::class);
    }

    public function wearableRecords(): HasMany
    {
        return $this->hasMany(WearableRecord::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }
}
