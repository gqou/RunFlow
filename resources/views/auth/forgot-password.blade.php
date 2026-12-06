@extends('layouts.auth')

@section('title', 'Lupa password')

@section('hero_title')
Kelola event lari<br>dari satu tempat
@endsection

@section('hero_subtitle')
Pantau progress, kelola peserta, dan komunikasi dengan EO — semua terintegrasi dalam satu dashboard.
@endsection

@section('content')
<div>
    <div class="mb-6">
        <h2 class="text-[1.65rem] font-extrabold text-slate-900 tracking-tight leading-tight">Lupa password</h2>
        <p class="text-slate-600 text-sm mt-1.5">Masukkan email akun Anda. Kami kirim tautan untuk membuat password baru.</p>
    </div>

    @if(session('status'))
        <div class="mb-5 border-l-4 border-teal-600 bg-teal-50 rounded-r-xl px-4 py-3 text-sm text-slate-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate data-busy-label="Mengirim tautan…">
        @csrf
        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   placeholder="nama@email.com" class="form-input py-2.5 @error('email') border-red-500 @enderror"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p id="email-error" class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary w-full py-3">Kirim tautan atur ulang</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        Sudah ingat?
        <a href="{{ route('login') }}" class="text-primary-700 font-bold underline decoration-primary-300 hover:decoration-current underline-offset-2">Kembali ke halaman masuk</a>
    </p>
</div>
@endsection
