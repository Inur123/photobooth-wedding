@extends('errors.layout')

@section('title', 'Permintaan belum berhasil')
@section('description', 'Silakan coba lagi atau kembali ke beranda.')

@section('actions')
<button type="button" class="primary" onclick="window.location.reload()">Coba lagi</button>
<a href="/">Ke beranda</a>
@endsection
