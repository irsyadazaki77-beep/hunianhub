<?php

namespace App\Http\Controllers;

use App\Models\TiketLaporan;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Throwable;

class TicketController extends Controller
{
    // Menampilkan daftar laporan
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless(
            in_array($user->role, ['admin', 'penghuni']),
            403
        );

        $query = TiketLaporan::with(['user', 'unit'])
            ->withExists('riwayatPenanganans')
            ->when(
                $user->role !== 'admin',
                fn ($q) => $q->where('user_id', $user->id)
            )
            ->when(
                $request->filled('q'),
                fn ($q) => $q->where(
                    'judul',
                    'like',
                    '%' . $request->string('q') . '%'
                )
            )
            ->when(
                $request->filled('status'),
                fn ($q) => $q->where(
                    'status',
                    $request->string('status')
                )
            )
            ->when(
                $request->filled('kategori'),
                fn ($q) => $q->where(
                    'kategori',
                    $request->string('kategori')
                )
            )
            ->latest();

        $tickets = $query->paginate(10)->withQueryString();

        return view('tickets.index', compact('tickets'));
    }

    // Menampilkan formulir tambah laporan
    public function create(Request $request)
    {
        abort_unless(
            $request->user()->role === 'penghuni'
            && $request->user()->unit_id !== null,
            403
        );

        return view('tickets.create');
    }

    // Menyimpan laporan baru
    public function store(StoreTicketRequest $request)
    {
        $data = $request->validated();

        $data['user_id'] = $request->user()->id;
        $data['unit_id'] = $request->user()->unit_id;
        $data['status'] = 'pending';

        $foto = null;

        try {

            // Menyimpan foto bukti apabila tersedia
            if ($request->hasFile('foto_bukti')) {

                $foto = $request->file('foto_bukti')
                    ->store('tiket-laporan', 'local');

                if (!$foto) {
                    throw new \RuntimeException(
                        'Gagal menyimpan foto.'
                    );
                }
            }

            $data['foto_bukti'] = $foto;

            // Menyimpan tiket ke database
            TiketLaporan::create($data);

        } catch (Throwable $e) {

            // Menghapus foto apabila penyimpanan tiket gagal
            if ($foto) {
                Storage::disk('local')->delete($foto);
            }

            // Draft browser tetap tersimpan apabila terjadi kegagalan
            throw $e;
        }

        // Konfirmasi bahwa laporan berhasil dibuat.
        // Digunakan untuk menghapus draft pada browser.
        return redirect()
            ->route('tickets.index')
            ->with('success', 'Laporan berhasil dibuat!')
            ->with('ticket_draft_created', true);
    }

    // Menampilkan detail laporan
    public function show(
        Request $request,
        TiketLaporan $ticket
    ) {
        $this->checkViewAccess($request, $ticket);

        $ticket->load([
            'user',
            'unit',
            'riwayatPenanganans' => fn ($q) => $q->with('admin')->latest(),
        ]);

        return view('tickets.show', compact('ticket'));
    }

    // Menampilkan dan mengunduh foto bukti
    public function photo(
        Request $request,
        TiketLaporan $ticket
    ) {
        $this->checkViewAccess($request, $ticket);

        abort_unless(
            $ticket->foto_bukti
            && Storage::disk('local')->exists(
                $ticket->foto_bukti
            ),
            404
        );

        // Download foto bukti
        if ($request->routeIs('tickets.download')) {

            $extension = pathinfo(
                $ticket->foto_bukti,
                PATHINFO_EXTENSION
            );

            return Storage::disk('local')->download(
                $ticket->foto_bukti,
                "bukti-tiket-{$ticket->id}.{$extension}"
            );
        }

        // Menampilkan foto bukti
        return Storage::disk('local')
            ->response($ticket->foto_bukti);
    }

    // Menampilkan formulir edit laporan
    public function edit(
        Request $request,
        TiketLaporan $ticket
    ) {
        $this->checkModifyAccess($request, $ticket);

        return view('tickets.edit', compact('ticket'));
    }

    // Memperbarui laporan
    public function update(
        UpdateTicketRequest $request,
        TiketLaporan $ticket
    ) {
        $data = $request->validated();

        unset($data['foto_bukti']);

        $fotoBaru = null;
        $fotoLama = null;

        try {

            DB::transaction(function () use (
                $request,
                $ticket,
                $data,
                &$fotoBaru,
                &$fotoLama
            ) {

                $ticket = TiketLaporan::query()
                    ->lockForUpdate()
                    ->findOrFail($ticket->id);

                $this->checkModifyAccess($request, $ticket);

                // Mengganti foto apabila pengguna memilih foto baru
                if ($request->hasFile('foto_bukti')) {

                    $fotoLama = $ticket->foto_bukti;

                    $fotoBaru = $request->file('foto_bukti')
                        ->store('tiket-laporan', 'local');

                    if (!$fotoBaru) {
                        throw new \RuntimeException(
                            'Gagal menyimpan foto.'
                        );
                    }

                    $data['foto_bukti'] = $fotoBaru;
                }

                $ticket->update($data);
            });

        } catch (Throwable $e) {

            if ($fotoBaru) {
                Storage::disk('local')->delete($fotoBaru);
            }

            throw $e;
        }

        // Menghapus foto lama setelah perubahan berhasil disimpan
        if ($fotoBaru && $fotoLama) {
            Storage::disk('local')->delete($fotoLama);
        }

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Laporan berhasil diperbarui!');
    }

    // Menghapus laporan
    public function destroy(
        Request $request,
        TiketLaporan $ticket
    ) {
        $foto = DB::transaction(function () use (
            $request,
            $ticket
        ) {

            $ticket = TiketLaporan::query()
                ->lockForUpdate()
                ->findOrFail($ticket->id);

            $this->checkModifyAccess($request, $ticket);

            $foto = $ticket->foto_bukti;

            $ticket->delete();

            return $foto;
        });

        if ($foto) {
            Storage::disk('local')->delete($foto);
        }

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Laporan berhasil dihapus!');
    }

    // Pemeriksaan hak akses melihat laporan
    private function checkViewAccess(
        Request $request,
        TiketLaporan $ticket
    ): void {
        $user = $request->user();

        abort_unless(
            $user->role === 'admin'
            || (
                $user->role === 'penghuni'
                && (int) $ticket->user_id === (int) $user->id
            ),
            403
        );
    }

    // Pemeriksaan hak akses edit dan hapus laporan
    private function checkModifyAccess(
        Request $request,
        TiketLaporan $ticket
    ): void {
        $user = $request->user();

        abort_unless(
            $user->role === 'penghuni'
            && (int) $ticket->user_id === (int) $user->id
            && $ticket->status === 'pending'
            && ! $ticket->riwayatPenanganans()->exists(),
            403
        );
    }
}
