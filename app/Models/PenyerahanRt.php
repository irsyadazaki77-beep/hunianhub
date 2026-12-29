<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenyerahanRt extends Model
{
    protected $fillable = [
        'nomor_surat',
        'tanggal_setor',
        'tujuan_rt',
        'jumlah_penghuni',
        'catatan',
        'created_by',
    ];

    public function penghunis(): HasMany
    {
        return $this->hasMany(User::class, 'penyerahan_rt_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function casts(): array
    {
        return [
            'tanggal_setor' => 'date',
            'jumlah_penghuni' => 'integer',
        ];
    }
}
