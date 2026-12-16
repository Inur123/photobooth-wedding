@extends('errors.layout')

@section('title', 'Halaman belum bisa dibuka')
@section('description', 'Kami sedang mengalami gangguan. Coba muat ulang halaman beberapa saat lagi.')

@section('actions')
<button type="button" class="primary" onclick="window.location.reload()">Coba lagi</button>
<a href="/">Ke beranda</a>
@endsection
