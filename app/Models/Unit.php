<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_unit', 'tipe', 'nominal_iuran', 'status'])]
class Unit extends Model
{
    use HasFactory;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function tiketLaporans(): HasMany
    {
        return $this->hasMany(TiketLaporan::class);
    }

    public function tagihanIurans(): HasMany
    {
        return $this->hasMany(TagihanIuran::class);
    }
}
