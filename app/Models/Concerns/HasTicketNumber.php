<?php

namespace App\Models\Concerns;

trait HasTicketNumber
{
    /**
     * Nomor referensi tiket berdasarkan tanggal pembuatan dan primary key.
     * Tidak membutuhkan kolom baru di database.
     */
    public function getNomorTiketAttribute(): ?string
    {
        $id = $this->getKey();
        $createdAt = $this->getAttribute('created_at');

        if ($id === null || $createdAt === null) {
            return null;
        }

        return 'HH-'.$createdAt->format('Ymd').'-'.str_pad(
            (string) $id,
            4,
            '0',
            STR_PAD_LEFT
        );
    }
}
