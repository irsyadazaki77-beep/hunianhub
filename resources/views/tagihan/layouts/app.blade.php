@extends('layouts.dashboard')

@section('page_title', 'Tagihan & Iuran')

@push('scripts')
    <script>
        @if (session('warning'))
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: @json(session('warning')) });
        @elseif (session('info'))
            Swal.fire({ icon: 'info', title: 'Informasi', text: @json(session('info')) });
        @endif
    </script>
@endpush
