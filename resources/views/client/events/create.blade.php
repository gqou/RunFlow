@extends('layouts.app')
@section('title', 'Buat Event Baru')
@section('nav_dashboard', 'active')

@section('content')
<div class="space-y-6">

    <x-page-header title="Ajukan event baru" :back="route('client.dashboard')" back-label="Kembali ke dashboard">
        Isi tiga bagian di bawah. EO akan meninjau pengajuan Anda dan memberi kabar lewat notifikasi.
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form utama --}}
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('client.events.store') }}" enctype="multipart/form-data" id="event-form">
                @csrf
                <div class="space-y-6">

                    {{-- Section: Informasi Event --}}
                    <div class="bg-white border border-slate-200 rounded-2xl p-6">
                        <div class="flex items-center gap-3 mb-5">
                            <span class="num w-9 h-9 rounded-xl bg-slate-900 text-white text-xl font-bold flex items-center justify-center shrink-0" aria-hidden="true">1</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Informasi event</h2>
                                <p class="text-sm text-slate-600">Nama, jenis, target peserta, dan tanggal race day</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="input-nama-event" class="form-label">Nama event <span class="text-red-600" aria-hidden="true">*</span></label>
                                <div class="relative">
                                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                    </svg>
                                    <input type="text" name="nama_event" value="{{ old('nama_event') }}" required
                                        class="form-input pl-9 @error('nama_event') border-red-500 @enderror" placeholder="Contoh: Jakarta Fun Run 2026" id="input-nama-event">
                                </div>
                                @error('nama_event')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="input-kategori-event" class="form-label">Jenis event <span class="text-red-600" aria-hidden="true">*</span></label>
                                <div class="relative">
                                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                    </svg>
                                    <select name="kategori_event" required class="form-input pl-9 appearance-none" id="input-kategori-event">
                                        <option value="">Pilih jenis event</option>
                                        @foreach($jenisEventOptions as $opt)
                                            <option value="{{ $opt }}" @selected(old('kategori_event') === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                    <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                                <p class="text-xs text-slate-600 mt-1.5">Misalnya Fun Run, Marathon, atau Charity Run</p>
                                @error('kategori_event')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="target-peserta" class="form-label">Target peserta <span class="text-red-600" aria-hidden="true">*</span></label>
                                    <div class="relative">
                                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <input type="number" name="target_peserta" value="{{ old('target_peserta') }}" required min="1"
                                            class="form-input pl-9" placeholder="500" id="target-peserta">
                                    </div>
                                    @error('target_peserta')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="input-tanggal-event" class="form-label">Tanggal race day <span class="text-red-600" aria-hidden="true">*</span></label>
                                    <div class="relative">
                                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <input type="date" name="tanggal_event" value="{{ old('tanggal_event') }}" required
                                            min="{{ date('Y-m-d') }}"
                                            class="form-input pl-9" id="input-tanggal-event">
                                    </div>
                                    @error('tanggal_event')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="input-lokasi" class="form-label">Lokasi start / finish</label>
                                    <input type="text" name="lokasi" id="input-lokasi" value="{{ old('lokasi') }}" maxlength="255"
                                        class="form-input @error('lokasi') border-red-500 @enderror" placeholder="Contoh: Monas, Jakarta Pusat">
                                    @error('lokasi')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="input-link-rute" class="form-label">Link peta rute</label>
                                    <input type="url" name="link_rute" id="input-link-rute" value="{{ old('link_rute') }}" maxlength="500"
                                        class="form-input @error('link_rute') border-red-500 @enderror" placeholder="https://strava.com/routes/...">
                                    <p class="text-xs text-slate-600 mt-1.5">Strava, Garmin, Google Maps, atau tautan lain. Boleh diisi nanti.</p>
                                    @error('link_rute')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <fieldset class="border-t border-slate-100 pt-5">
                                <legend class="text-sm font-bold text-slate-900">Pengambilan race pack (RPC)</legend>
                                <p class="text-xs text-slate-600 mt-0.5 mb-3">Opsional. Tempat dan tanggal peserta mengambil BIB, jersey, dan medali.</p>
                                <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_10rem_10rem] gap-4">
                                    <div>
                                        <label for="input-lokasi-rpc" class="form-label">Lokasi RPC</label>
                                        <input type="text" name="lokasi_rpc" id="input-lokasi-rpc" value="{{ old('lokasi_rpc') }}" maxlength="255"
                                            class="form-input @error('lokasi_rpc') border-red-500 @enderror" placeholder="Contoh: Mall Senayan City, Atrium">
                                        @error('lokasi_rpc')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="input-rpc-mulai" class="form-label">Mulai</label>
                                        <input type="date" name="rpc_mulai" id="input-rpc-mulai" value="{{ old('rpc_mulai') }}" min="{{ date('Y-m-d') }}"
                                            class="form-input @error('rpc_mulai') border-red-500 @enderror">
                                        @error('rpc_mulai')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="input-rpc-selesai" class="form-label">Sampai</label>
                                        <input type="date" name="rpc_selesai" id="input-rpc-selesai" value="{{ old('rpc_selesai') }}" min="{{ date('Y-m-d') }}"
                                            class="form-input @error('rpc_selesai') border-red-500 @enderror">
                                        @error('rpc_selesai')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                    </div>

                    {{-- Section: Kategori Lomba --}}
                    <div class="bg-white border border-slate-200 rounded-2xl p-6">
                        <div class="flex items-start justify-between gap-3 mb-5">
                            <div class="flex items-center gap-3">
                                <span class="num w-9 h-9 rounded-xl bg-slate-900 text-white text-xl font-bold flex items-center justify-center shrink-0" aria-hidden="true">2</span>
                                <div>
                                    <h2 class="text-base font-bold text-slate-900">Kategori lomba</h2>
                                    <p class="text-sm text-slate-600">Jarak yang bisa dipilih peserta, beserta kuotanya</p>
                                </div>
                            </div>
                            <button type="button" id="add-kategori"
                                class="btn-secondary shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                Tambah kategori
                            </button>
                        </div>

                        <div id="kategori-rows" class="space-y-3">
                            @php
                                $oldKategori = old('kategori_lomba', [
                                    ['nama' => '5K',  'kuota' => '', 'jarak' => '5',  'jam_start' => '06:00', 'cut_off' => ''],
                                    ['nama' => '10K', 'kuota' => '', 'jarak' => '10', 'jam_start' => '05:30', 'cut_off' => ''],
                                ]);
                            @endphp
                            @foreach($oldKategori as $i => $kat)
                            <div class="kategori-row p-3 bg-slate-50 border border-slate-200 rounded-xl">
                                @include('client.events.partials.kategori-row-fields', ['idx' => $i, 'kat' => $kat])
                            </div>
                            @endforeach
                        </div>

                        <template id="kategori-row-template">
                            @include('client.events.partials.kategori-row-fields', ['idx' => '__IDX__', 'kat' => []])
                        </template>

                        <datalist id="kategori-presets">
                            @foreach($kategoriPresets as $preset)
                                <option value="{{ $preset }}">
                            @endforeach
                        </datalist>

                        <div class="mt-4 flex flex-col sm:flex-row gap-3">
                            <div class="flex-1 flex items-center justify-between px-4 py-3 border-t-2 border-slate-900">
                                <span class="text-sm text-slate-700 font-semibold">Total kuota kategori</span>
                                <span id="total-kuota" class="num text-2xl font-bold text-slate-900">0</span>
                            </div>
                            <div id="kuota-match-indicator" class="hidden items-center gap-2 px-3 py-2 rounded-xl text-xs font-medium"></div>
                        </div>
                    </div>

                    {{-- Section: Dokumen --}}
                    <div class="bg-white border border-slate-200 rounded-2xl p-6">
                        <div class="flex items-center gap-3 mb-5">
                            <span class="num w-9 h-9 rounded-xl bg-slate-900 text-white text-xl font-bold flex items-center justify-center shrink-0" aria-hidden="true">3</span>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Dokumen TOR <span class="font-normal text-slate-500">(opsional)</span></h2>
                                <p class="text-sm text-slate-600">Terms of Reference membantu EO memahami kebutuhan event</p>
                            </div>
                        </div>

                        <label for="file-tor-input"
                            class="group flex flex-col items-center justify-center border-2 border-dashed border-slate-300 rounded-2xl p-8 cursor-pointer hover:border-primary-500 hover:bg-primary-50/40 focus-within:border-primary-500 transition-colors"
                            id="file-drop-zone">
                            <div class="w-12 h-12 bg-slate-100 group-hover:bg-primary-100 rounded-2xl flex items-center justify-center mb-3 transition-colors">
                                <svg class="w-6 h-6 text-slate-500 group-hover:text-primary-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-800">Pilih file atau seret ke sini</p>
                            <p class="text-xs text-slate-600 mt-1">PDF, DOC, atau DOCX, maksimal 10 MB</p>
                            <input type="file" name="file_tor" accept=".pdf,.doc,.docx" id="file-tor-input" class="sr-only">
                            <p id="file-name" class="text-sm text-slate-900 font-semibold mt-3 hidden"></p>
                        </label>
                    </div>

                    {{-- Action Bar --}}
                    <div class="flex flex-col-reverse sm:flex-row gap-3 sm:justify-end sm:items-center">
                        <a href="{{ route('client.dashboard') }}" class="btn-secondary">Batal</a>
                        <button type="submit" class="btn-primary px-6 py-2.5">Ajukan event ke EO</button>
                    </div>

                </div>
            </form>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-4">

            {{-- Ringkasan Preview --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="font-bold text-slate-900 mb-1">Ringkasan pengajuan</h2>
                <p class="text-sm text-slate-600 mb-4">Terisi otomatis saat Anda mengisi form.</p>
                <div class="text-sm">
                    <div class="py-2 border-b border-slate-100">
                        <p class="text-xs text-slate-600 mb-0.5">Nama event</p>
                        <p id="preview-nama" class="font-semibold text-slate-900 truncate">—</p>
                    </div>
                    <div class="py-2 border-b border-slate-100">
                        <p class="text-xs text-slate-600 mb-0.5">Jenis event</p>
                        <p id="preview-jenis" class="font-semibold text-slate-900">—</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="py-2 border-b border-slate-100">
                            <p class="text-xs text-slate-600 mb-0.5">Tanggal</p>
                            <p id="preview-tanggal" class="font-semibold text-slate-900">—</p>
                        </div>
                        <div class="py-2 border-b border-slate-100">
                            <p class="text-xs text-slate-600 mb-0.5">Target</p>
                            <p id="preview-target" class="font-semibold text-slate-900">—</p>
                        </div>
                    </div>
                    <div class="py-2 border-b border-slate-100">
                        <p class="text-xs text-slate-600 mb-0.5">Kategori lomba</p>
                        <p id="preview-kategori-count" class="font-semibold text-slate-900">2 kategori</p>
                    </div>
                </div>
            </div>

            {{-- Tips --}}
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="font-bold text-slate-900 mb-3">Sebelum mengajukan</h2>
                <ul class="space-y-2.5 text-sm text-slate-700">
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mt-2 shrink-0" aria-hidden="true"></span>
                        Pastikan total kuota kategori mendekati target peserta
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mt-2 shrink-0" aria-hidden="true"></span>
                        Gunakan nama kategori yang familiar (5K, 10K, 21K)
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mt-2 shrink-0" aria-hidden="true"></span>
                        Event berstatus Pending sampai EO meninjaunya
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mt-2 shrink-0" aria-hidden="true"></span>
                        File TOR membantu EO memahami kebutuhan event Anda
                    </li>
                </ul>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    let rowIndex = document.querySelectorAll('.kategori-row').length;
    const container = document.getElementById('kategori-rows');

    const KATEGORI_ROW_HTML = (idx) => document.getElementById('kategori-row-template').innerHTML.replaceAll('__IDX__', idx);

    function updateTotalKuota() {
        let total = 0;
        document.querySelectorAll('.kuota-input').forEach(el => total += parseInt(el.value) || 0);
        document.getElementById('total-kuota').textContent = total.toLocaleString('id-ID');
        updateKuotaMatch(total);
        updatePreview();
    }

    function updateKuotaMatch(total) {
        const target = parseInt(document.getElementById('target-peserta').value) || 0;
        const indicator = document.getElementById('kuota-match-indicator');
        if (!target || !total) {
            indicator.classList.add('hidden');
            indicator.classList.remove('flex');
            return;
        }
        indicator.classList.remove('hidden');
        indicator.classList.add('flex');
        if (total === target) {
            indicator.className = 'flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium bg-teal-50 text-teal-800 border border-teal-200';
            indicator.innerHTML = '<svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Kuota sesuai target';
        } else if (Math.abs(total - target) / target <= 0.1) {
            indicator.className = 'flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium bg-amber-50 text-amber-800 border border-amber-200';
            indicator.innerHTML = '<svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg> Hampir sesuai (±10%)';
        } else {
            indicator.className = 'flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium bg-red-50 text-red-800 border border-red-200';
            indicator.innerHTML = '<svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg> Kuota beda ' + Math.abs(total - target).toLocaleString('id-ID') + ' dari target';
        }
    }

    function updatePreview() {
        const nama = document.getElementById('input-nama-event').value;
        const jenis = document.getElementById('input-kategori-event');
        const tanggal = document.getElementById('input-tanggal-event').value;
        const target = document.getElementById('target-peserta').value;
        const kategoriCount = document.querySelectorAll('.kategori-row').length;

        document.getElementById('preview-nama').textContent = nama || '—';
        document.getElementById('preview-jenis').textContent = jenis.value || '—';

        if (tanggal) {
            const d = new Date(tanggal + 'T00:00:00');
            document.getElementById('preview-tanggal').textContent = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        } else {
            document.getElementById('preview-tanggal').textContent = '—';
        }

        document.getElementById('preview-target').textContent = target ? parseInt(target).toLocaleString('id-ID') + ' orang' : '—';
        document.getElementById('preview-kategori-count').textContent = kategoriCount + ' kategori';
    }

    function bindRemove(btn) {
        btn.addEventListener('click', function () {
            if (document.querySelectorAll('.kategori-row').length <= 1) return;
            btn.closest('.kategori-row').remove();
            updateTotalKuota();
        });
    }

    // Isi jarak otomatis dari nama kategori (5K -> 5, 21K/Half -> 21,1) selama belum diubah manual.
    function tebakJarak(nama) {
        const n = (nama || '').toLowerCase();
        if (n.includes('half')) return '21.1';
        if (n.includes('marathon') && !n.includes('ultra')) return '42.2';
        const m = n.match(/(\d+(?:[.,]\d+)?)\s*(k|km)\b/);
        if (!m) return '';
        const km = parseFloat(m[1].replace(',', '.'));
        return km === 21 ? '21.1' : km === 42 ? '42.2' : String(km);
    }
    function bindJarak(row) {
        const nama = row.querySelector('.kategori-nama');
        const jarak = row.querySelector('.kategori-jarak');
        if (!nama || !jarak) return;
        jarak.addEventListener('input', () => { jarak.dataset.manual = jarak.value ? '1' : ''; });
        nama.addEventListener('input', () => {
            if (jarak.dataset.manual) return;
            jarak.value = tebakJarak(nama.value);
        });
    }
    document.querySelectorAll('.kategori-row').forEach(bindJarak);

    document.querySelectorAll('.remove-kategori').forEach(bindRemove);
    document.querySelectorAll('.kuota-input').forEach(el => el.addEventListener('input', updateTotalKuota));
    document.getElementById('target-peserta').addEventListener('input', updateTotalKuota);
    ['input-nama-event', 'input-kategori-event', 'input-tanggal-event'].forEach(id => {
        document.getElementById(id).addEventListener('input', updatePreview);
        document.getElementById(id).addEventListener('change', updatePreview);
    });

    updateTotalKuota();
    updatePreview();

    document.getElementById('add-kategori').addEventListener('click', function () {
        const row = document.createElement('div');
        row.className = 'kategori-row p-3 bg-slate-50 border border-slate-200 rounded-xl';
        row.innerHTML = KATEGORI_ROW_HTML(rowIndex);
        container.appendChild(row);
        bindRemove(row.querySelector('.remove-kategori'));
        row.querySelector('.kuota-input').addEventListener('input', updateTotalKuota);
        bindJarak(row);
        row.querySelector('input[type="text"]').focus();
        rowIndex++;
        updatePreview();
    });

    // File upload
    const fileInput = document.getElementById('file-tor-input');
    const fileName = document.getElementById('file-name');
    const dropZone = document.getElementById('file-drop-zone');

    fileInput.addEventListener('change', function () {
        if (this.files.length > 0) {
            fileName.textContent = this.files[0].name;
            fileName.classList.remove('hidden');
            dropZone.classList.add('border-primary-400', 'bg-primary-50/30');
        } else {
            fileName.classList.add('hidden');
            dropZone.classList.remove('border-primary-400', 'bg-primary-50/30');
        }
    });

    dropZone.addEventListener('dragover', function (e) {
        e.preventDefault();
        this.classList.add('border-primary-400', 'bg-primary-50/30');
    });
    dropZone.addEventListener('dragleave', function () {
        if (!fileInput.files.length) {
            this.classList.remove('border-primary-400', 'bg-primary-50/30');
        }
    });
    dropZone.addEventListener('drop', function (e) {
        e.preventDefault();
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
        }
    });
})();
</script>
@endpush
@endsection
