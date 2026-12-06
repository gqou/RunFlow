{{-- Dialog EO untuk melengkapi info lomba. Dibuka dari tombol "Ubah" di kartu Info lomba. --}}
@php
    $raceErrors = collect($errors->keys())->contains(fn ($k) => in_array($k, ['lokasi', 'link_rute', 'lokasi_rpc', 'rpc_mulai', 'rpc_selesai']) || str_starts_with($k, 'kategori.'));
@endphp
<dialog id="dialog-info-lomba" class="w-full max-w-2xl rounded-2xl p-0 shadow-2xl backdrop:bg-night-900/50" aria-labelledby="dialog-info-lomba-title"
        @if($raceErrors) data-open-on-load @endif>
    <form method="POST" action="{{ route('eo.events.race-detail', $event) }}" class="p-6 space-y-5" novalidate>
        @csrf @method('PATCH')
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="dialog-info-lomba-title" class="text-lg font-bold text-slate-900">Ubah info lomba</h2>
                <p class="text-sm text-slate-600 mt-0.5">Client melihat info ini di halaman event mereka.</p>
            </div>
            <button type="button" class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100" onclick="this.closest('dialog').close()" aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="ri-lokasi" class="form-label">Lokasi start / finish</label>
                <input id="ri-lokasi" name="lokasi" type="text" maxlength="255" value="{{ old('lokasi', $event->lokasi) }}" class="form-input @error('lokasi') border-red-500 @enderror" placeholder="Contoh: Monas, Jakarta Pusat">
                @error('lokasi')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ri-rute" class="form-label">Link peta rute</label>
                <input id="ri-rute" name="link_rute" type="url" maxlength="500" value="{{ old('link_rute', $event->link_rute) }}" class="form-input @error('link_rute') border-red-500 @enderror" placeholder="https://strava.com/routes/...">
                @error('link_rute')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="text-sm font-bold text-slate-900 mb-2">Pengambilan race pack</legend>
            <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_9.5rem_9.5rem] gap-4">
                <div>
                    <label for="ri-rpc" class="form-label">Lokasi RPC</label>
                    <input id="ri-rpc" name="lokasi_rpc" type="text" maxlength="255" value="{{ old('lokasi_rpc', $event->lokasi_rpc) }}" class="form-input @error('lokasi_rpc') border-red-500 @enderror">
                    @error('lokasi_rpc')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ri-rpc-mulai" class="form-label">Mulai</label>
                    <input id="ri-rpc-mulai" name="rpc_mulai" type="date" max="{{ $event->tanggal_event->toDateString() }}" value="{{ old('rpc_mulai', $event->rpc_mulai?->toDateString()) }}" class="form-input @error('rpc_mulai') border-red-500 @enderror">
                    @error('rpc_mulai')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ri-rpc-selesai" class="form-label">Sampai</label>
                    <input id="ri-rpc-selesai" name="rpc_selesai" type="date" max="{{ $event->tanggal_event->toDateString() }}" value="{{ old('rpc_selesai', $event->rpc_selesai?->toDateString()) }}" class="form-input @error('rpc_selesai') border-red-500 @enderror">
                    @error('rpc_selesai')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        @if($event->kategoriLomba->isNotEmpty())
        <fieldset>
            <legend class="text-sm font-bold text-slate-900 mb-2">Kategori</legend>
            <div class="space-y-3">
                @foreach($event->kategoriLomba as $kat)
                <div class="grid grid-cols-3 sm:grid-cols-[8rem_repeat(3,minmax(0,1fr))] gap-3 items-end p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <p class="col-span-3 sm:col-span-1 font-semibold text-slate-900 text-sm sm:pb-2.5">{{ $kat->nama_kategori }}</p>
                    <div>
                        <label for="ri-k{{ $kat->id }}-jarak" class="text-xs font-semibold text-slate-700 mb-1 block">Jarak (km)</label>
                        <input id="ri-k{{ $kat->id }}-jarak" name="kategori[{{ $kat->id }}][jarak]" type="number" step="0.1" min="0.1" max="250" inputmode="decimal"
                               value="{{ old("kategori.{$kat->id}.jarak", $kat->jarak_km) }}" class="form-input @error("kategori.{$kat->id}.jarak") border-red-500 @enderror">
                    </div>
                    <div>
                        <label for="ri-k{{ $kat->id }}-jam" class="text-xs font-semibold text-slate-700 mb-1 block">Jam start</label>
                        <input id="ri-k{{ $kat->id }}-jam" name="kategori[{{ $kat->id }}][jam_start]" type="time"
                               value="{{ old("kategori.{$kat->id}.jam_start", $kat->jam_start) }}" class="form-input @error("kategori.{$kat->id}.jam_start") border-red-500 @enderror">
                    </div>
                    <div>
                        <label for="ri-k{{ $kat->id }}-cot" class="text-xs font-semibold text-slate-700 mb-1 block">Cut-off (menit)</label>
                        <input id="ri-k{{ $kat->id }}-cot" name="kategori[{{ $kat->id }}][cut_off]" type="number" min="10" max="2880" step="5" inputmode="numeric"
                               value="{{ old("kategori.{$kat->id}.cut_off", $kat->cut_off_menit) }}" class="form-input @error("kategori.{$kat->id}.cut_off") border-red-500 @enderror">
                    </div>
                    @foreach(['jarak', 'jam_start', 'cut_off'] as $f)
                        @error("kategori.{$kat->id}.$f")<p class="col-span-full text-sm text-red-700">{{ $message }}</p>@enderror
                    @endforeach
                </div>
                @endforeach
            </div>
        </fieldset>
        @endif

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" class="btn-secondary" onclick="this.closest('dialog').close()">Batal</button>
            <button type="submit" class="btn-primary">Simpan info lomba</button>
        </div>
    </form>
</dialog>
@if($raceErrors)
@push('scripts')
<script>document.getElementById('dialog-info-lomba')?.showModal();</script>
@endpush
@endif
