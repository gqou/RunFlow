@extends('layouts.auth')

@section('title', 'Buat password baru')

@section('hero_title')
Kelola event lari<br>dari satu tempat
@endsection

@section('hero_subtitle')
Pantau progress, kelola peserta, dan komunikasi dengan EO — semua terintegrasi dalam satu dashboard.
@endsection

@section('content')
<div>
    <div class="mb-6">
        <h2 class="text-[1.65rem] font-extrabold text-slate-900 tracking-tight leading-tight">Buat password baru</h2>
        <p class="text-slate-600 text-sm mt-1.5">Minimal 8 karakter. Setelah disimpan, masuk dengan password ini.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"
                   class="form-input py-2.5 @error('email') border-red-500 @enderror">
            @error('email')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="form-label">Password baru</label>
            <input id="password" name="password" type="password" required autofocus autocomplete="new-password"
                   class="form-input py-2.5 @error('password') border-red-500 @enderror">
            @error('password')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="form-label">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input py-2.5">
        </div>
        <button type="submit" class="btn-primary w-full py-3">Simpan password baru</button>
    </form>
</div>
@endsection
