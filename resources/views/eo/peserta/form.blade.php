@extends('layouts.app')
@php $baru = ! $peserta->exists; @endphp
@section('title', ($baru ? 'Tambah peserta' : 'Edit peserta') . ' — ' . $event->nama_event)
@section('nav_peserta', 'active')

@section('content')
<div class="max-w-2xl mx-auto">
    <x-page-header :title="$baru ? 'Tambah peserta' : 'Edit peserta'" :back="route('eo.events.peserta', $event)" back-label="Kembali ke daftar peserta">
        {{ $event->nama_event }}
    </x-page-header>

    <form method="POST" action="{{ $baru ? route('eo.events.peserta.store', $event) : route('eo.peserta.update', $peserta) }}"
          class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5" novalidate>
        @csrf
        @unless($baru) @method('PATCH') @endunless

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="sm:col-span-2">
                <label for="nama_peserta" class="form-label">Nama <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="nama_peserta" name="nama_peserta" type="text" required autocomplete="off"
                       value="{{ old('nama_peserta', $peserta->nama_peserta) }}"
                       class="form-input @error('nama_peserta') border-red-500 @enderror"
                       @error('nama_peserta') aria-invalid="true" aria-describedby="nama_peserta-error" @enderror>
                @error('nama_peserta')<p id="nama_peserta-error" class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="id_pendaftaran" class="form-label">Nomor pendaftaran</label>
                <input id="id_pendaftaran" name="id_pendaftaran" type="text" autocomplete="off"
                       value="{{ old('id_pendaftaran', $peserta->id_pendaftaran) }}" placeholder="Mis. JFR-011"
                       class="form-input @error('id_pendaftaran') border-red-500 @enderror"
                       @error('id_pendaftaran') aria-invalid="true" aria-describedby="id_pendaftaran-error" @enderror>
                @error('id_pendaftaran')<p id="id_pendaftaran-error" class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="form-label">Kategori lomba <span class="text-red-600" aria-hidden="true">*</span></legend>
            @php
                $terisi = $event->peserta()->selectRaw('id_kategori_lomba, COUNT(*) as n')->groupBy('id_kategori_lomba')->pluck('n', 'id_kategori_lomba');
                $pilihan = (int) old('id_kategori_lomba', $peserta->id_kategori_lomba);
            @endphp
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach($event->kategoriLomba as $kat)
                    @php
                        $n = (int) ($terisi[$kat->id] ?? 0);
                        $milikSendiri = ! $baru && (int) $peserta->id_kategori_lomba === $kat->id;
                        $penuh = $n >= $kat->kuota && ! $milikSendiri;
                    @endphp
                    <label class="relative flex flex-col gap-0.5 border rounded-xl px-3 py-2.5 cursor-pointer transition-colors has-[:checked]:border-slate-900 has-[:checked]:bg-slate-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500 {{ $penuh ? 'opacity-60 cursor-not-allowed border-slate-200' : 'border-slate-300 hover:border-slate-400' }}">
                        <input type="radio" name="id_kategori_lomba" value="{{ $kat->id }}" class="sr-only" @checked($pilihan === $kat->id) @disabled($penuh)>
                        <span class="font-semibold text-slate-900">{{ $kat->nama_kategori }}</span>
                        <span class="text-xs tabular-nums {{ $penuh ? 'text-accent-700 font-semibold' : 'text-slate-600' }}">{{ $n }} / {{ $kat->kuota }}{{ $penuh ? ', penuh' : '' }}</span>
                    </label>
                @endforeach
            </div>
            @error('id_kategori_lomba')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <fieldset>
                <legend class="form-label">Gender <span class="text-red-600" aria-hidden="true">*</span></legend>
                @php $g = old('gender', $peserta->gender); @endphp
                <div class="flex gap-2">
                    @foreach(['L' => 'Laki-laki', 'P' => 'Perempuan'] as $val => $label)
                    <label class="flex-1 text-center whitespace-nowrap border border-slate-300 rounded-xl px-2 py-2 text-sm font-semibold text-slate-700 cursor-pointer hover:border-slate-400 has-[:checked]:bg-slate-900 has-[:checked]:text-white has-[:checked]:border-slate-900 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500">
                        <input type="radio" name="gender" value="{{ $val }}" class="sr-only" @checked($g === $val)>{{ $label }}
                    </label>
                    @endforeach
                </div>
                @error('gender')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </fieldset>
            <div>
                <label for="usia" class="form-label">Usia <span class="text-red-600" aria-hidden="true">*</span></label>
                <input id="usia" name="usia" type="number" min="1" max="120" inputmode="numeric" required
                       value="{{ old('usia', $peserta->usia) }}" class="form-input @error('usia') border-red-500 @enderror">
                @error('usia')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ukuran_jersey" class="form-label">Ukuran jersey</label>
                <input id="ukuran_jersey" name="ukuran_jersey" type="text" list="ukuran-jersey" placeholder="M"
                       value="{{ old('ukuran_jersey', $peserta->ukuran_jersey) }}" class="form-input @error('ukuran_jersey') border-red-500 @enderror">
                <datalist id="ukuran-jersey">
                    @foreach(['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $u)<option value="{{ $u }}">@endforeach
                </datalist>
                @error('ukuran_jersey')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="sm:w-1/2">
            <label for="nominal_pembayaran" class="form-label">Nominal pembayaran (Rp)</label>
            <input id="nominal_pembayaran" name="nominal_pembayaran" type="number" min="0" step="1000" inputmode="numeric"
                   value="{{ old('nominal_pembayaran', $peserta->nominal_pembayaran ?? 0) }}" class="form-input @error('nominal_pembayaran') border-red-500 @enderror">
            @error('nominal_pembayaran')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-3 sm:justify-end pt-2 border-t border-slate-100">
            <a href="{{ route('eo.events.peserta', $event) }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">{{ $baru ? 'Tambah peserta' : 'Simpan perubahan' }}</button>
        </div>
    </form>
</div>
@endsection
