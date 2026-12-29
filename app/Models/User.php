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
    'penyerahan_rt_id',
    'kode_verifikasi_lapor',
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

    public function penyerahanRt(): BelongsTo
    {
        return $this->belongsTo(PenyerahanRt::class, 'penyerahan_rt_id');
    }

    public function ensureKodeVerifikasiLapor(): string
    {
        if (blank($this->kode_verifikasi_lapor)) {
            $this->forceFill([
                'kode_verifikasi_lapor' => (string) \Illuminate\Support\Str::uuid(),
            ])->saveQuietly();
        }

        return (string) $this->kode_verifikasi_lapor;
    }

    public function isOverdueLaporRt(): bool
    {
        if ($this->role !== 'penghuni' || $this->status_lapor_rt !== 'belum_lapor') {
            return false;
        }

        $startDate = $this->tanggal_masuk ?? $this->created_at;

        return $startDate !== null && $startDate->copy()->addHours(24)->isPast();
    }

    public function sisaHariTinggal(): ?int
    {
        if ($this->role !== 'penghuni' || ! $this->estimasi_selesai) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->estimasi_selesai->copy()->startOfDay(), false);
    }

    public function masaTinggalStatus(): ?string
    {
        $sisa = $this->sisaHariTinggal();
        if ($sisa === null) {
            return null;
        }

        if ($sisa < 0) {
            return 'lewat';
        }

        if ($sisa <= 14) {
            return 'segera';
        }

        return null;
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
