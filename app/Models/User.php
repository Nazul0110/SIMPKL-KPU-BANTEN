<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'is_active',
        'remember_token', 'pengajuan_id', 'must_change_password', 'password_reset_at', 'activation_hash', 'activation_token',
        'activation_expires_at', 'activated_at',
    ];

    protected $hidden = ['password', 'remember_token', 'activation_hash', 'activation_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_reset_at' => 'datetime',
            'activation_token' => 'encrypted',
            'activation_expires_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    public static function newActivationToken(): array
    {
        $token = \Illuminate\Support\Str::random(64);
        return [
            'activation_hash' => hash('sha256', $token),
            'activation_token' => $token,
            'activation_expires_at' => now()->addDays(14),
        ];
    }

    public function pengajuan() { return $this->belongsTo(PengajuanMagang::class, 'pengajuan_id'); }
    public function absensi() { return $this->hasMany(Absensi::class); }
}
