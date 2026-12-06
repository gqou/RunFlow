@extends('errors.layout')
@section('title', 'Sedang pemeliharaan')
@section('code', '503')
@section('heading', 'RunFlow sedang dalam pemeliharaan')
@section('message', 'Kami sedang memperbarui sistem. Silakan kembali beberapa menit lagi.')
@section('actions')
    <button type="button" onclick="location.reload()" class="btn-primary">Muat ulang</button>
@endsection
