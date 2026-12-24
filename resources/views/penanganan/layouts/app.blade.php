@extends('layouts.dashboard')

@section('page_title', 'Tracking & Penanganan')

@if (session('info'))
    @push('scripts')
        <script>
            Swal.fire({ icon: 'info', title: 'Informasi', text: @json(session('info')) });
        </script>
    @endpush
@endif
