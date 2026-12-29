<?php

namespace App\Models;

use App\Models\Concerns\HasTicketNumber;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'unit_id',
    'judul',
    'kategori',
    'deskripsi',
    'foto_bukti',
    'foto_tambahan',
    'urgensi',
    'status',
])]
class TiketLaporan extends Model
{
    use HasFactory, HasTicketNumber;

    protected function casts(): array
    {
        return [
            'foto_tambahan' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function riwayatPenanganans(): HasMany
    {
        return $this->hasMany(RiwayatPenanganan::class);
    }
}
