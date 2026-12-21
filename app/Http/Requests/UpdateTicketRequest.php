<?php

namespace App\Http\Requests;

use App\Models\TiketLaporan;

class UpdateTicketRequest extends StoreTicketRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ticket = $this->route('ticket');

        return $user !== null
            && $user->role === 'penghuni'
            && $ticket instanceof TiketLaporan
            && (int) $ticket->user_id === (int) $user->id
            && $ticket->status === 'pending';
    }
}
