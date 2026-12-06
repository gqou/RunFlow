<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar',
        'password',
        'role',
        'status_akun',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isClient(): bool
    {
        return $this->role === 'Client';
    }

    public function isEO(): bool
    {
        return $this->role === 'EO';
    }

    public function isAktif(): bool
    {
        return $this->status_akun === 'Aktif';
    }

    public function clientProfile(): HasOne
    {
        return $this->hasOne(ClientProfile::class, 'user_id');
    }

    public function eoProfile(): HasOne
    {
        return $this->hasOne(EoProfile::class, 'user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'id_client');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'id_pengirim');
    }
}
