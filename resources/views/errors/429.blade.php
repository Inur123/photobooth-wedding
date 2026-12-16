@extends('errors.layout')

@section('title', 'Tunggu sebentar')
@section('description', 'Ada beberapa permintaan dalam waktu singkat. Coba lagi setelah beberapa saat.')

@section('actions')
<button type="button" class="primary" onclick="window.location.reload()">Coba lagi</button>
<a href="/">Ke beranda</a>
@endsection
