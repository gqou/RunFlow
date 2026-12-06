{{-- Isi satu baris kategori lomba. $idx = indeks array (atau "__IDX__" untuk template JS), $kat = nilai lama. --}}
@php
    $err = fn ($f) => is_numeric($idx) && $errors->has("kategori_lomba.$idx.$f");
@endphp
<div class="grid grid-cols-[minmax(0,1fr)_6.5rem_auto] gap-3 items-end">
    <div class="min-w-0">
        <label for="kat-{{ $idx }}-nama" class="text-xs font-semibold text-slate-700 mb-1 block">Nama kategori</label>
        <input type="text" id="kat-{{ $idx }}-nama" name="kategori_lomba[{{ $idx }}][nama]" value="{{ $kat['nama'] ?? '' }}"
               list="kategori-presets" required class="form-input kategori-nama {{ $err('nama') ? 'border-red-500' : '' }}" placeholder="Contoh: 5K">
    </div>
    <div class="min-w-0">
        <label for="kat-{{ $idx }}-kuota" class="text-xs font-semibold text-slate-700 mb-1 block">Kuota</label>
        <input type="number" id="kat-{{ $idx }}-kuota" name="kategori_lomba[{{ $idx }}][kuota]" value="{{ $kat['kuota'] ?? '' }}"
               required min="1" class="form-input kuota-input {{ $err('kuota') ? 'border-red-500' : '' }}" placeholder="100">
    </div>
    <button type="button" class="remove-kategori w-10 h-10 flex items-center justify-center text-slate-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors" aria-label="Hapus kategori ini">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>
<div class="grid grid-cols-3 gap-3 mt-3 sm:pr-[3.25rem]">
    <div class="min-w-0">
        <label for="kat-{{ $idx }}-jarak" class="text-xs font-semibold text-slate-700 mb-1 block">Jarak (km)</label>
        <input type="number" id="kat-{{ $idx }}-jarak" name="kategori_lomba[{{ $idx }}][jarak]" value="{{ $kat['jarak'] ?? '' }}"
               step="0.1" min="0.1" max="250" inputmode="decimal" class="form-input kategori-jarak {{ $err('jarak') ? 'border-red-500' : '' }}" placeholder="5">
    </div>
    <div class="min-w-0">
        <label for="kat-{{ $idx }}-jam" class="text-xs font-semibold text-slate-700 mb-1 block">Jam start</label>
        <input type="time" id="kat-{{ $idx }}-jam" name="kategori_lomba[{{ $idx }}][jam_start]" value="{{ $kat['jam_start'] ?? '' }}"
               class="form-input {{ $err('jam_start') ? 'border-red-500' : '' }}">
    </div>
    <div class="min-w-0">
        <label for="kat-{{ $idx }}-cot" class="text-xs font-semibold text-slate-700 mb-1 block">Cut-off (menit)</label>
        <input type="number" id="kat-{{ $idx }}-cot" name="kategori_lomba[{{ $idx }}][cut_off]" value="{{ $kat['cut_off'] ?? '' }}"
               min="10" max="2880" step="5" inputmode="numeric" class="form-input {{ $err('cut_off') ? 'border-red-500' : '' }}" placeholder="90">
    </div>
</div>
@if(is_numeric($idx))
    @foreach(['nama', 'kuota', 'jarak', 'jam_start', 'cut_off'] as $f)
        @error("kategori_lomba.$idx.$f")<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
    @endforeach
@endif
