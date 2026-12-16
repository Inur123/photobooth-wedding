@extends('errors.layout')

@section('title', 'Masuk untuk melanjutkan')
@section('description', 'Gunakan akun yang terhubung dengan acara ini untuk membuka halaman tersebut.')

@section('actions')
<a href="/login" class="primary">Masuk</a>
<a href="/">Ke beranda</a>
@endsection
