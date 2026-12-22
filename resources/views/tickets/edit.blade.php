@extends('layouts.dashboard')

@section('title', 'Edit Laporan')
@section('page_title', 'Edit Laporan #' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT))

@section('content')
    @include('tickets._form', ['ticket' => $ticket])
@endsection
