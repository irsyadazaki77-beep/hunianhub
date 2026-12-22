<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'unit_id',
    'name',
    'email',
    'no_hp',
    'nik',
    'asal_daerah',
    'status_penghuni',
    'kontak_darurat',
    'foto_ktp_path',
    'tanggal_masuk',
    'estimasi_selesai',
    'status_lapor_rt',
    'role',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tiketLaporans(): HasMany
    {
        return $this->hasMany(TiketLaporan::class);
    }

    public function tagihanIurans(): HasMany
    {
        return $this->hasMany(TagihanIuran::class);
    }

    public function riwayatHunians(): HasMany
    {
        return $this->hasMany(RiwayatHunian::class)->latest('tanggal_masuk');
    }

    public function isOverdueLaporRt(): bool
    {
        if ($this->role !== 'penghuni' || $this->status_lapor_rt !== 'belum_lapor') {
            return false;
        }

        $startDate = $this->tanggal_masuk ?? $this->created_at;

        return $startDate !== null && $startDate->copy()->addHours(24)->isPast();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'tanggal_masuk' => 'date',
            'estimasi_selesai' => 'date',
            'password' => 'hashed',
        ];
    }
}
