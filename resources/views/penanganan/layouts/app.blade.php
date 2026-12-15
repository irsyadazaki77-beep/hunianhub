@extends('layouts.dashboard')

@section('page_title', 'Tracking & Penanganan')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
@endpush

@prepend('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
@endprepend

@push('scripts')
    <script>
        @if (session('warning'))
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: @json(session('warning')) });
        @elseif (session('info'))
            Swal.fire({ icon: 'info', title: 'Informasi', text: @json(session('info')) });
        @endif

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form.classList.contains('form-confirm')) return;

            e.preventDefault();
            Swal.fire({
                title: form.dataset.title || 'Yakin melanjutkan?',
                text: form.dataset.text || 'Tindakan ini akan memproses data.',
                icon: form.dataset.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: form.dataset.confirmColor || '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: form.dataset.confirmText || 'Ya, Lanjutkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
@endpush
