@extends('errors.layout')

@section('title', 'Layanan sedang diperbarui')
@section('description', 'Silakan kembali beberapa saat lagi.')

@section('actions')
<button type="button" class="primary" onclick="window.location.reload()">Coba lagi</button>
<a href="/">Ke beranda</a>
@endsection
