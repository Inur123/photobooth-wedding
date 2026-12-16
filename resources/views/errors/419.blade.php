@extends('errors.layout')

@section('title', 'Sesi sudah berakhir')
@section('description', 'Muat ulang halaman untuk melanjutkan.')

@section('actions')
<button type="button" class="primary" onclick="window.location.reload()">Coba lagi</button>
<a href="/">Ke beranda</a>
@endsection
