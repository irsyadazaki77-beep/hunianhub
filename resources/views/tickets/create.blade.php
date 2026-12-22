@extends('layouts.dashboard')

@section('title', 'Buat Laporan')
@section('page_title', 'Buat Laporan Kerusakan')

@section('content')
    @include('tickets._form', ['ticket' => null])
@endsection
