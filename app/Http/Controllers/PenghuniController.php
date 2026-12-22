<?php

namespace App\Http\Controllers;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PenghuniController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status_lapor_rt')->toString();
        $search = $request->string('q')->trim()->toString();

        $penghunis = User::with('unit')
            ->where('role', 'penghuni')
            ->when(in_array($status, ['tercatat_rt', 'menunggu_verifikasi', 'belum_lapor'], true), fn ($q) => $q->where('status_lapor_rt', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('asal_daerah', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn ($u) => $u->where('nama_unit', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => User::where('role', 'penghuni')->count(),
            'tercatat' => User::where('role', 'penghuni')->where('status_lapor_rt', 'tercatat_rt')->count(),
            'menunggu' => User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count(),
            'belum' => User::where('role', 'penghuni')->where('status_lapor_rt', 'belum_lapor')->count(),
        ];

        return view('admin.penghuni.index', compact('penghunis', 'summary', 'status', 'search'));
    }

    public function verifikasiRt(User $user): RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        if (empty($user->nik) || empty($user->asal_daerah)) {
            return back()->with('error', 'Penghuni belum melengkapi NIK dan Asal Daerah.');
        }

        $user->update(['status_lapor_rt' => 'tercatat_rt']);

        return back()->with('success', "{$user->name} ditandai sudah tercatat di laporan RT/RW.");
    }

    public function batalVerifikasiRt(User $user): RedirectResponse
    {
        abort_if($user->role !== 'penghuni', 404);

        $newStatus = (! empty($user->nik) && ! empty($user->asal_daerah))
            ? 'menunggu_verifikasi'
            : 'belum_lapor';

        $user->update(['status_lapor_rt' => $newStatus]);

        return back()->with('success', "Status verifikasi RT/RW {$user->name} berhasil dibatalkan.");
    }

    public function cetakRekapPdf(Request $request): Response
    {
        $status = $request->string('status_lapor_rt')->toString();
        $search = $request->string('q')->trim()->toString();

        $penghunis = User::with('unit')
            ->where('role', 'penghuni')
            ->when(in_array($status, ['tercatat_rt', 'menunggu_verifikasi', 'belum_lapor'], true), fn ($q) => $q->where('status_lapor_rt', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('asal_daerah', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn ($u) => $u->where('nama_unit', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->get();

        $pdf = Pdf::loadView('admin.penghuni.pdf', compact('penghunis', 'status'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('rekap-penduduk-nonpermanen-rtrw.pdf');
    }
}
