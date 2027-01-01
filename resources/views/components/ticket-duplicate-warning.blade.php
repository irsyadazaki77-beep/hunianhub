@php
    $warning = session('ticket_duplicate_warning');
    $resident = auth()->user();
@endphp

@if (
    is_array($warning)
    && $resident
    && $resident->role === 'penghuni'
    && (int) ($warning['user_id'] ?? 0) === (int) $resident->id
    && (int) ($warning['unit_id'] ?? 0) === (int) $resident->unit_id
    && ! empty($warning['matches'])
)
    <div class="alert alert-warning border mb-3" role="alert">
        <h2 class="h6 fw-bold mb-2">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
            Kemungkinan laporan duplikat
        </h2>

        <p class="small mb-2">
            Ada laporan aktif milik kamu dengan kategori dan judul yang sama atau mirip.
            Periksa laporan sebelumnya agar kendala tidak dilaporkan berulang kali.
            Laporan baru belum disimpan.
        </p>

        <ul class="list-unstyled mb-3">
            @foreach ($warning['matches'] as $match)
                <li class="bg-light text-dark border rounded p-2 mb-2">
                    <a class="fw-semibold text-dark text-break"
                       href="{{ route('tickets.show', $match['id']) }}"
                       target="_blank" rel="noopener noreferrer">
                        {{ $match['nomor_tiket'] ?? '#'.$match['id'] }} —
                        {{ $match['judul'] }}
                        <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
                        <span class="visually-hidden">(buka di tab baru)</span>
                    </a>
                    <div class="small">
                        Status: {{ $match['status'] === 'proses' ? 'Diproses' : 'Pending' }}
                    </div>
                </li>
            @endforeach
        </ul>

        <input type="hidden" name="duplicate_fingerprint" value="{{ $warning['fingerprint'] }}">

        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="confirm_duplicate"
                   value="1" id="confirm_duplicate">
            <label class="form-check-label fw-semibold" for="confirm_duplicate">
                Kendala ini berbeda. Saya tetap ingin mengirim laporan baru.
            </label>
        </div>

        <p class="small mt-2 mb-0">
            Jika tetap melanjutkan, pilih kembali foto utama dan foto tambahan yang diperlukan,
            lalu klik Kirim Laporan. Jangan centang jika kendalanya sama.
        </p>
    </div>
@endif
