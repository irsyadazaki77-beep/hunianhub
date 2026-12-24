<?php

namespace App\Http\Controllers\Penanganan;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateStatusTiketRequest;
use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TiketPenangananController extends Controller
{
    public function show(Request $request, TiketLaporan $tiket): View
    {
        $user = $request->user();
        abort_if($user->role !== 'admin' && $tiket->user_id !== $user->id, 403, 'Anda tidak memiliki akses ke tiket ini.');

        $tiket->load([
            'user',
            'unit',
            'riwayatPenanganans' => fn ($q) => $q->with('admin')->latest(),
        ]);

        return view('penanganan.tiket.show', compact('tiket'));
    }

    public function exportPdf(Request $request, TiketLaporan $tiket): Response
    {
        $user = $request->user();
        abort_if($user->role !== 'admin' && $tiket->user_id !== $user->id, 403, 'Anda tidak memiliki akses ke tiket ini.');

        $tiket->load([
            'user',
            'unit',
            'riwayatPenanganans' => fn ($q) => $q->with('admin')->orderBy('created_at')->orderBy('id'),
        ]);

        return Pdf::loadView('penanganan.tiket.export_pdf', compact('tiket'))
            ->setPaper('a4', 'portrait')
            ->download("tracking-tiket-{$tiket->id}.pdf");
    }

    public function updateStatus(UpdateStatusTiketRequest $request, TiketLaporan $tiket): RedirectResponse
    {
        $validated = $request->validated();

        $fotoPath = null;
        if ($request->hasFile('foto_hasil')) {
            $fotoPath = $request->file('foto_hasil')->store('penanganan', 'public');
        }

        DB::transaction(function () use ($tiket, $validated, $fotoPath, $request) {
            $tiket->update([
                'status' => $validated['status'],
            ]);

            RiwayatPenanganan::create([
                'tiket_laporan_id' => $tiket->id,
                'admin_id' => $request->user()->id,
                'status_update' => $validated['status'],
                'catatan' => $validated['catatan'],
                'foto_hasil' => $fotoPath,
            ]);
        });

        return redirect()
            ->route('penanganan.tiket.show', $tiket)
            ->with('success', 'Status tiket berhasil diperbarui ke "'.ucfirst($validated['status']).'" dan dicatat ke riwayat penanganan.');
    }
}
