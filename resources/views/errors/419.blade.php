@extends('errors.layout')
@section('title', 'Sesi habis')
@section('code', '419')
@section('heading', 'Sesi Anda sudah habis')
@section('message', 'Halaman terlalu lama dibiarkan terbuka, jadi data yang Anda kirim tidak diproses. Muat ulang halaman lalu kirim lagi.')
@section('actions')
    <button type="button" onclick="history.back()" class="btn-primary">Kembali dan coba lagi</button>
    <a href="{{ route('login') }}" class="btn-secondary">Masuk lagi</a>
@endsection
