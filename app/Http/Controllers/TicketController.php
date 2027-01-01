<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\TiketLaporan;
use App\Services\TicketDuplicateDetector;
use App\Services\TicketExtraPhotos;
use App\Support\TicketUrgency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless(in_array($user->role, ['admin', 'penghuni']), 403);

        $urgensi = $request->query('urgensi');

        $query = TiketLaporan::with(['user', 'unit'])
            ->withExists('riwayatPenanganans')
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('q'), fn ($q) => $q->where('judul', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->string('kategori')))
            ->when(TicketUrgency::isValid($urgensi), fn ($q) => $q->where('urgensi', $urgensi))
            ->latest();

        $tickets = $query->paginate(10)->withQueryString();

        return view('tickets.index', compact('tickets'));
    }

    public function create(Request $request)
    {
        abort_unless(
            $request->user()->role === 'penghuni'
            && $request->user()->unit_id !== null,
            403
        );

        return view('tickets.create');
    }

    public function store(
        StoreTicketRequest $request,
        TicketExtraPhotos $photos,
        TicketDuplicateDetector $duplicates
    )
    {
        abort_unless(
            $request->user()->role === 'penghuni'
            && $request->user()->unit_id !== null,
            403
        );

        $data = $request->validated();
        $urgensi = TicketUrgency::validated($request);
        $data['urgensi'] = $urgensi['urgensi'] ?? TicketUrgency::DEFAULT;
        $files = $photos->validate($request);
        $photos->requirePrimary($files, $request->hasFile('foto_bukti'));

        unset($data['foto_tambahan'], $data['hapus_foto_tambahan']);

        $data['user_id'] = $request->user()->id;
        $data['unit_id'] = $request->user()->unit_id;
        $data['status'] = 'pending';

        // Check for an existing active ticket before writing any files or rows.
        $matches = $duplicates->find(
            (int) $data['user_id'],
            (int) $data['unit_id'],
            $data['kategori'],
            $data['judul']
        );

        if ($matches !== []) {
            $fingerprint = $duplicates->fingerprint(
                (int) $data['user_id'],
                (int) $data['unit_id'],
                $data['kategori'],
                $data['judul'],
                $matches
            );

            if (! $duplicates->confirmed($request, $fingerprint)) {
                return redirect()
                    ->route('tickets.create')
                    ->withInput([
                        'judul' => $data['judul'],
                        'kategori' => $data['kategori'],
                        'deskripsi' => $data['deskripsi'],
                        'urgensi' => $data['urgensi'],
                    ])
                    ->with('ticket_duplicate_warning', [
                        'user_id' => $data['user_id'],
                        'unit_id' => $data['unit_id'],
                        'matches' => $matches,
                        'fingerprint' => $fingerprint,
                    ]);
            }
        }

        $foto = null;
        $tambahan = [];

        try {
            if ($request->hasFile('foto_bukti')) {
                $foto = $request->file('foto_bukti')->store('tiket-laporan', 'local');

                if (! $foto) {
                    throw new RuntimeException('Gagal menyimpan foto utama.');
                }
            }

            $tambahan = $photos->store($files);
            $data['foto_bukti'] = $foto;
            $data['foto_tambahan'] = $tambahan;

            TiketLaporan::create($data);
        } catch (Throwable $e) {
            if ($foto) {
                Storage::disk('local')->delete($foto);
            }
            $photos->delete($tambahan);

            throw $e;
        }

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Laporan berhasil dibuat!')
            ->with('ticket_draft_created', true);
    }

    public function show(Request $request, TiketLaporan $ticket)
    {
        $this->checkViewAccess($request, $ticket);

        $ticket->load([
            'user',
            'unit',
            'riwayatPenanganans' => fn ($q) => $q->with('admin')->latest(),
        ]);

        return view('tickets.show', compact('ticket'));
    }

    public function photo(Request $request, TiketLaporan $ticket, TicketExtraPhotos $photos)
    {
        $this->checkViewAccess($request, $ticket);

        $path = $ticket->foto_bukti;
        $name = "bukti-tiket-{$ticket->id}";

        if ($request->query->has('tambahan')) {
            // The requested index is not treated as a filesystem path.
            $index = $request->query->all()['tambahan'] ?? null;
            $path = $photos->pathFor($ticket->foto_tambahan ?? [], $index);

            abort_unless($path, 404);

            $name .= '-tambahan-'.((int) $index + 1);
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        if ($request->routeIs('tickets.download')) {
            $extension = pathinfo($path, PATHINFO_EXTENSION);

            return Storage::disk('local')->download($path, "{$name}.{$extension}");
        }

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function edit(Request $request, TiketLaporan $ticket)
    {
        $this->checkModifyAccess($request, $ticket);

        return view('tickets.edit', compact('ticket'));
    }

    public function update(UpdateTicketRequest $request, TiketLaporan $ticket, TicketExtraPhotos $photos)
    {
        $data = array_replace($request->validated(), TicketUrgency::validated($request));
        $files = $photos->validate($request);
        $hapusTambahan = $request->boolean('hapus_foto_tambahan');

        unset($data['foto_bukti'], $data['foto_tambahan'], $data['hapus_foto_tambahan']);

        $fotoBaru = null;
        $fotoLama = null;
        $tambahanBaru = null;
        $tambahanLama = [];

        try {
            DB::transaction(function () use (
                $request,
                $ticket,
                $data,
                $files,
                $hapusTambahan,
                $photos,
                &$fotoBaru,
                &$fotoLama,
                &$tambahanBaru,
                &$tambahanLama
            ) {
                $ticket = TiketLaporan::query()
                    ->lockForUpdate()
                    ->findOrFail($ticket->id);

                $this->checkModifyAccess($request, $ticket);

                $photos->requirePrimary(
                    $files,
                    $request->hasFile('foto_bukti') || (bool) $ticket->foto_bukti
                );

                if ($request->hasFile('foto_bukti')) {
                    $fotoLama = $ticket->foto_bukti;

                    $fotoBaru = $request->file('foto_bukti')->store('tiket-laporan', 'local');

                    if (! $fotoBaru) {
                        throw new RuntimeException('Gagal menyimpan foto utama.');
                    }

                    $data['foto_bukti'] = $fotoBaru;
                }

                if ($files !== [] || $hapusTambahan) {
                    $tambahanLama = $ticket->foto_tambahan ?? [];
                    // An empty array represents an explicit removal, not an unchanged upload.
                    $tambahanBaru = $photos->store($files);
                    $data['foto_tambahan'] = $tambahanBaru;
                }

                $ticket->update($data);
            });
        } catch (Throwable $e) {
            if ($fotoBaru) {
                Storage::disk('local')->delete($fotoBaru);
            }

            $photos->delete($tambahanBaru ?? []);

            throw $e;
        }

        if ($fotoBaru && $fotoLama) {
            Storage::disk('local')->delete($fotoLama);
        }

        if ($tambahanBaru !== null) {
            $photos->delete($tambahanLama);
        }

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Laporan berhasil diperbarui!');
    }

    public function destroy(Request $request, TiketLaporan $ticket, TicketExtraPhotos $photos)
    {
        $paths = DB::transaction(function () use ($request, $ticket) {
            $ticket = TiketLaporan::query()
                ->lockForUpdate()
                ->findOrFail($ticket->id);

            $this->checkModifyAccess($request, $ticket);

            $paths = $ticket->foto_tambahan ?? [];

            if ($ticket->foto_bukti) {
                $paths[] = $ticket->foto_bukti;
            }

            $ticket->delete();

            return $paths;
        });

        $photos->delete($paths);

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Laporan berhasil dihapus!');
    }

    private function checkViewAccess(Request $request, TiketLaporan $ticket): void
    {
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

    private function checkModifyAccess(Request $request, TiketLaporan $ticket): void
    {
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
