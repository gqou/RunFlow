@extends('layouts.app')
@section('title', 'Profil')

@section('content')
@php
    $client = $user->clientProfile;
    $eo = $user->eoProfile;
@endphp
<div class="max-w-3xl mx-auto space-y-6">
    <x-page-header title="Profil">
        Data akun {{ $user->isClient() ? 'dan instansi yang dilihat EO saat meninjau event Anda' : 'Anda sebagai staf EO' }}.
    </x-page-header>

    {{-- Data akun --}}
    <form method="POST" action="{{ route('profile.update') }}" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" novalidate>
        @csrf @method('PATCH')
        <div>
            <h2 class="font-bold text-slate-900">Data akun</h2>
            <p class="text-sm text-slate-600 mt-0.5">Email ini dipakai untuk masuk dan menerima pemberitahuan.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label for="name" class="form-label">Nama akun <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" required autocomplete="name" value="{{ old('name', $user->name) }}"
                       class="form-input @error('name') border-red-500 @enderror">
                @error('name')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="form-label">Email <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email', $user->email) }}"
                       class="form-input @error('email') border-red-500 @enderror">
                @error('email')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        @if($user->isClient())
            <div class="pt-5 border-t border-slate-100">
                <h2 class="font-bold text-slate-900">Instansi</h2>
                <p class="text-sm text-slate-600 mt-0.5">Ditampilkan ke EO di setiap event yang Anda ajukan.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="nama_instansi" class="form-label">Nama instansi</label>
                    <input id="nama_instansi" name="nama_instansi" type="text" autocomplete="organization" placeholder="PT, komunitas, atau dinas"
                           value="{{ old('nama_instansi', $client?->nama_instansi) }}" class="form-input @error('nama_instansi') border-red-500 @enderror">
                    @error('nama_instansi')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="nama_pic" class="form-label">Nama PIC</label>
                    <input id="nama_pic" name="nama_pic" type="text" placeholder="Penanggung jawab"
                           value="{{ old('nama_pic', $client?->nama_pic) }}" class="form-input @error('nama_pic') border-red-500 @enderror">
                    @error('nama_pic')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="no_hp" class="form-label">Nomor HP</label>
                    <input id="no_hp" name="no_hp" type="tel" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx"
                           value="{{ old('no_hp', $client?->no_hp) }}" class="form-input @error('no_hp') border-red-500 @enderror">
                    @error('no_hp')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="alamat" class="form-label">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3" autocomplete="street-address"
                              class="form-input @error('alamat') border-red-500 @enderror">{{ old('alamat', $client?->alamat) }}</textarea>
                    @error('alamat')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-5 border-t border-slate-100">
                <div>
                    <label for="nama_staff" class="form-label">Nama staf</label>
                    <input id="nama_staff" name="nama_staff" type="text" value="{{ old('nama_staff', $eo?->nama_staff) }}"
                           class="form-input @error('nama_staff') border-red-500 @enderror">
                    @error('nama_staff')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="jabatan" class="form-label">Jabatan</label>
                    <input id="jabatan" name="jabatan" type="text" autocomplete="organization-title" value="{{ old('jabatan', $eo?->jabatan) }}"
                           class="form-input @error('jabatan') border-red-500 @enderror">
                    @error('jabatan')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        @endif

        <div class="flex justify-end pt-2">
            <button type="submit" class="btn-primary">Simpan profil</button>
        </div>
    </form>

    {{-- Password --}}
    <form method="POST" action="{{ route('profile.password') }}" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" novalidate>
        @csrf @method('PUT')
        <div>
            <h2 class="font-bold text-slate-900">Ganti password</h2>
            <p class="text-sm text-slate-600 mt-0.5">
                Minimal 8 karakter.
                @if($user->google_id)
                    Akun Anda terhubung dengan Google. Kalau belum pernah membuat password, pakai
                    <a href="{{ route('password.request') }}" class="font-semibold text-primary-700 underline decoration-primary-300 hover:decoration-current underline-offset-2">Lupa password</a> setelah keluar.
                @endif
            </p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label for="current_password" class="form-label">Password saat ini</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                       class="form-input @error('current_password', 'password') border-red-500 @enderror">
                @error('current_password', 'password')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="form-label">Password baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password"
                       class="form-input @error('password', 'password') border-red-500 @enderror">
                @error('password', 'password')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="form-label">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-input">
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="btn-secondary">Ganti password</button>
        </div>
    </form>
</div>
@endsection
