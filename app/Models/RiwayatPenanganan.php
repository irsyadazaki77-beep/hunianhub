<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tiket_laporan_id', 'admin_id', 'status_update', 'catatan', 'foto_hasil'])]
class RiwayatPenanganan extends Model
{
    use HasFactory;

    public function tiketLaporan(): BelongsTo
    {
        return $this->belongsTo(TiketLaporan::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
