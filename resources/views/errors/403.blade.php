@extends('errors.layout')

@section('title', 'Akses terbatas')
@section('description', 'Akun ini tidak punya akses ke halaman tersebut. Hubungi penyelenggara untuk memastikan tautannya benar.')

@section('actions')
<a href="/login" class="primary">Masuk</a>
<a href="/">Ke beranda</a>
@endsection
