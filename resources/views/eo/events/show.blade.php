@extends('layouts.app')
@section('title', $event->nama_event)
@section('nav_dashboard', 'active')

@section('content')
<div class="space-y-6">

    @php
        $clientName = $event->client->clientProfile?->nama_instansi ?? $event->client->name;
        $done  = $event->progress->where('status_tahapan', 'Done')->count();
        $total = $event->progress->count();
        $pct = $event->target_peserta > 0 ? min(100, round($stats['jumlah_peserta'] / $event->target_peserta * 100)) : 0;
        $daysUntil = (int) now()->startOfDay()->diffInDays($event->tanggal_event, false);
        $isActive = !in_array($event->status_event, ['Completed', 'Rejected']);
    @endphp

    <x-page-header :title="$event->nama_event" :back="route('eo.dashboard')" back-label="Kembali ke dashboard">
        <span class="num text-base font-bold text-slate-900 px-1.5 border border-slate-900 rounded-sm leading-tight" title="Nomor event">{{ $event->nomorBib() }}</span>
        <span>{{ $clientName }}</span>
        <span>{{ $event->kategori_event }}</span>
        <span>{{ $event->tanggal_event->locale('id')->translatedFormat('l, d F Y') }}</span>
        @include('components.status-badge', ['status' => $event->status_event])
        <x-slot:actions>
            <button type="button" data-drawer-open="drawer-chat-client" class="btn-secondary relative">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                Diskusi dengan Client
                @if($firstUnreadId)
                    <span class="absolute -top-1 -right-1 w-3 h-3 bg-accent-500 border-2 border-white rounded-full"></span>
                    <span class="sr-only">(ada pesan baru)</span>
                @endif
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- Keputusan / status event: satu panel aksi yang jelas --}}
    @if($event->isPending())
    <section class="bg-white border border-accent-200 border-l-4 border-l-accent-500 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4" aria-labelledby="h-keputusan">
        <div>
            <h2 id="h-keputusan" class="font-bold text-slate-900">Pengajuan baru menunggu keputusan Anda</h2>
            <p class="text-sm text-slate-600 mt-1">Periksa info event dan dokumen TOR. Client akan diberi tahu setelah Anda memutuskan.</p>
        </div>
        <div class="flex gap-2 shrink-0">
            <button type="button" onclick="document.getElementById('reject-form') && (document.getElementById('reject-form').dataset.mode = ''); document.getElementById('reject-modal').classList.remove('hidden'); document.getElementById('reject-modal-reason')?.focus()"
                class="btn-secondary text-red-700 border-red-300 hover:bg-red-50">
                Tolak
            </button>
            <form method="POST" action="{{ route('eo.events.approve', $event) }}">
                @csrf
                <button type="submit" class="btn-primary">Setujui event</button>
            </form>
        </div>
    </section>
    @elseif($event->isRejected())
    <section class="bg-white border border-slate-200 border-l-4 border-l-red-600 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4" role="alert">
        <div>
            <h2 class="font-bold text-slate-900">Event ini ditolak</h2>
            @if($event->alasan_penolakan)
                <p class="text-sm text-slate-700 mt-1">{{ $event->alasan_penolakan }}</p>
            @endif
        </div>
        <form method="POST" action="{{ route('eo.events.unreject', $event) }}" class="shrink-0"
            data-confirm="Aktifkan kembali event ini?" data-confirm-detail="Status event akan berubah dari Rejected menjadi In Progress dan Client akan diberi tahu." data-confirm-label="Aktifkan kembali" data-confirm-danger="false">
            @csrf
            <button type="submit" class="btn-secondary">Batalkan penolakan</button>
        </form>
    </section>
    @elseif($event->isInProgress())
    @php $canComplete = $event->canBeCompleted(); @endphp
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4" aria-labelledby="h-status">
        <div>
            <h2 id="h-status" class="font-bold text-slate-900">Status event</h2>
            @if(! $canComplete)
                <p class="text-sm text-slate-600 mt-1">Event bisa ditandai selesai setelah data peserta diunggah dan semua tahapan berstatus Done.</p>
            @else
                <p class="text-sm text-slate-600 mt-1">Semua syarat terpenuhi. Event siap ditandai selesai.</p>
            @endif
        </div>
        <form method="POST" action="{{ route('eo.events.update-status', $event) }}" id="eo-status-form" class="flex items-center gap-2 w-full md:w-auto shrink-0">
            @csrf @method('PATCH')
            <label for="eo-status-select" class="sr-only">Ubah status event</label>
            <select name="status_event" id="eo-status-select" class="form-input flex-1 min-w-0 md:w-52 md:flex-none">
                <option value="In Progress" selected>In Progress</option>
                @foreach($event->allowedTransitions() as $s)
                    <option value="{{ $s }}" @disabled($s === 'Completed' && ! $canComplete)>
                        {{ $s }}{{ $s === 'Completed' && ! $canComplete ? ' (belum siap)' : '' }}
                    </option>
                @endforeach
            </select>
            <input type="hidden" name="alasan_penolakan" id="eo-reject-reason" value="">
            <button type="submit" class="btn-primary whitespace-nowrap">Simpan status</button>
        </form>
    </section>
    @endif

    @if($event->review)
    <section class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 flex items-start gap-4" aria-label="Penilaian dari Client">
        <p class="flex items-baseline gap-1 shrink-0">
            <span class="num text-4xl font-bold text-slate-900">{{ $event->review->rating }}</span>
            <span class="num text-lg font-semibold text-slate-500">/ 5</span>
        </p>
        <div>
            <h2 class="font-bold text-slate-900">Penilaian dari Client</h2>
            @if($event->review->komentar)
                <p class="text-sm text-slate-700 mt-1">{{ $event->review->komentar }}</p>
            @endif
        </div>
    </section>
    @endif

    {{-- Modal tolak (Pending → Rejected, atau In Progress → Rejected) --}}
    <div id="reject-modal" class="hidden fixed inset-0 z-[80] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="reject-title">
        <div class="absolute inset-0 bg-night-900/50" onclick="document.getElementById('reject-modal').classList.add('hidden')"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
            <h2 id="reject-title" class="text-lg font-bold text-slate-900">Tolak event ini?</h2>
            <p class="text-sm text-slate-600 mt-1 mb-4">Alasan Anda akan dikirim ke Client agar mereka bisa memperbaiki pengajuan.</p>
            <form method="POST" action="{{ route('eo.events.reject', $event) }}" id="reject-form" class="space-y-4">
                @csrf
                <div>
                    <label for="reject-modal-reason" class="form-label">Alasan penolakan <span class="text-red-600" aria-hidden="true">*</span></label>
                    <textarea name="alasan_penolakan" id="reject-modal-reason" rows="4" required minlength="10" maxlength="1000"
                        class="form-input" placeholder="Contoh: Tanggal event bentrok dengan event lain di lokasi yang sama.">{{ old('alasan_penolakan') }}</textarea>
                    <p class="text-xs text-slate-600 mt-1">Minimal 10 karakter.</p>
                    @error('alasan_penolakan')
                        <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex gap-2 justify-end">
                    <button type="button" onclick="document.getElementById('reject-modal').classList.add('hidden')" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-danger">Tolak event</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Angka utama --}}
    <dl class="grid grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-2xl overflow-hidden divide-x divide-y lg:divide-y-0 divide-slate-200">
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Peserta terdaftar</dt>
            <dd class="mt-1 flex items-baseline gap-1.5">
                <span class="num text-4xl font-bold text-slate-900">{{ number_format($stats['jumlah_peserta'], 0, ',', '.') }}</span>
                <span class="num text-lg font-semibold text-slate-500">/ {{ number_format($event->target_peserta, 0, ',', '.') }}</span>
            </dd>
            <div class="mt-2 h-1.5 bg-slate-100 rounded-full overflow-hidden" role="img" aria-label="{{ $pct }}% dari target">
                <div class="h-full bg-primary-600 rounded-full" style="width: {{ $pct }}%"></div>
            </div>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Tahapan selesai</dt>
            <dd class="mt-1 flex items-baseline gap-1.5">
                <span class="num text-4xl font-bold text-slate-900" id="stat-tahapan-done">{{ $done }}</span>
                <span class="num text-lg font-semibold text-slate-500">/ {{ $total }}</span>
            </dd>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Kategori lomba</dt>
            <dd class="num text-4xl font-bold text-slate-900 mt-1">{{ $event->kategoriLomba->count() }}</dd>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Menuju race day</dt>
            <x-race-countdown :event="$event" />
        </div>
    </dl>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 min-w-0" data-tabs data-tabs-default="tahapan">
            <div role="tablist" aria-label="Bagian event" class="flex overflow-x-auto overflow-y-hidden border-b border-slate-200 mb-6">
                <x-tab-button name="tahapan" :count="$done . '/' . $total">Tahapan</x-tab-button>
                <x-tab-button name="peserta" :count="number_format($stats['jumlah_peserta'], 0, ',', '.')">Peserta</x-tab-button>
            </div>

            <div role="tabpanel" id="panel-tahapan" aria-labelledby="tab-tahapan" class="space-y-6">
            @if($event->isCompleted())
                <x-finisher-sheet :event="$event" />
            @endif

            {{-- Tahapan --}}
            <section class="card" aria-labelledby="h-tahapan">
                <div class="flex items-start justify-between mb-5 flex-wrap gap-3">
                    <div>
                        <h2 id="h-tahapan" class="text-lg font-bold text-slate-900">Tahapan penyelenggaraan</h2>
                        <p class="text-sm text-slate-600 mt-1">Status tersimpan begitu dipilih. Seret pegangan di kiri untuk mengubah urutan. Client melihat semua perubahan ini.</p>
                    </div>
                    <form method="POST" action="{{ route('eo.events.progress.template', $event) }}">
                        @csrf
                        <button type="submit" class="btn-secondary">Pakai template tahapan</button>
                    </form>
                </div>

                @if($errors->has('nama_tahapan') || $errors->has('status_tahapan'))
                <div class="mb-4 bg-white border border-slate-200 border-l-4 border-l-red-600 rounded-xl px-4 py-3 text-sm text-slate-800" role="alert">
                    @foreach($errors->get('nama_tahapan') as $error)<p>{{ $error }}</p>@endforeach
                    @foreach($errors->get('status_tahapan') as $error)<p>{{ $error }}</p>@endforeach
                </div>
                @endif

                <x-race-route :progress="$event->progress" :days-until="$isActive ? $daysUntil : null" class="mb-5" />

                @if($event->progress->isEmpty())
                    <p class="text-sm text-slate-600 py-6 text-center border border-dashed border-slate-300 rounded-xl mb-5">Belum ada tahapan. Pakai template atau tambahkan satu per satu di bawah.</p>
                @else
                    <ol class="space-y-2 mb-2" id="progress-sortable">
                        @foreach($event->progress as $prog)
                        @php
                            $tahapanStatus = $prog->status_tahapan === 'On Progress' ? 'In Progress' : $prog->status_tahapan;
                            $isEditing = (string) old('progress_id') === (string) $prog->id;
                        @endphp
                        <li class="progress-item bg-white border border-slate-200 rounded-xl hover:border-slate-300 transition-colors" data-id="{{ $prog->id }}">
                            <div class="flex items-start gap-2 p-2.5">
                                <button type="button" class="drag-handle cursor-grab active:cursor-grabbing text-slate-400 hover:text-slate-700 transition-colors px-1 py-1.5" aria-label="Seret untuk mengubah urutan tahapan {{ $prog->nama_tahapan }}">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M7 4a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0zM7 16a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                </button>

                                <span class="progress-number num w-6 text-center text-xl font-bold text-slate-900 pt-0.5">{{ $loop->iteration }}</span>

                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3">
                                        <div class="flex-1 min-w-0 pt-1">
                                            <p class="font-semibold text-slate-900 {{ $tahapanStatus === 'Done' ? 'line-through decoration-slate-400' : '' }}" data-stage-name>{{ $prog->nama_tahapan }}</p>
                                            @if($prog->catatan)
                                                <p class="text-sm text-slate-600 mt-0.5">{{ $prog->catatan }}</p>
                                            @endif
                                        </div>

                                        {{-- Status: tersimpan otomatis saat dipilih --}}
                                        <fieldset class="stage-status shrink-0" data-url="{{ route('eo.progress.update', $prog) }}">
                                            <legend class="sr-only">Status tahapan {{ $prog->nama_tahapan }}</legend>
                                            <div class="inline-flex rounded-lg border border-slate-300 bg-slate-50 p-0.5">
                                                @foreach(['Pending' => 'Belum', 'In Progress' => 'Berjalan', 'Done' => 'Selesai'] as $val => $lbl)
                                                    <label class="cursor-pointer">
                                                        <input type="radio" name="status-{{ $prog->id }}" value="{{ $val }}" class="peer sr-only" @checked($tahapanStatus === $val)>
                                                        <span class="block px-2.5 py-1 rounded-md text-xs font-semibold text-slate-600 transition-colors hover:text-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500
                                                            {{ $val === 'Done' ? 'peer-checked:bg-slate-900' : ($val === 'In Progress' ? 'peer-checked:bg-teal-700' : 'peer-checked:bg-amber-500') }} peer-checked:text-white">{{ $lbl }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </fieldset>
                                    </div>

                                    {{-- Form edit nama & catatan, tersembunyi sampai tombol Edit diklik --}}
                                    <form method="POST" action="{{ route('eo.progress.update', $prog) }}" id="stage-edit-{{ $prog->id }}"
                                          class="mt-3 space-y-2 {{ $isEditing ? '' : 'hidden' }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="progress_id" value="{{ $prog->id }}">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <div>
                                                <label class="text-xs font-semibold text-slate-700" for="tahap-nama-{{ $prog->id }}">Nama tahapan</label>
                                                <input id="tahap-nama-{{ $prog->id }}" type="text" name="nama_tahapan" value="{{ $isEditing ? old('nama_tahapan') : $prog->nama_tahapan }}" class="form-input" required>
                                            </div>
                                            <div>
                                                <label class="text-xs font-semibold text-slate-700" for="tahap-catatan-{{ $prog->id }}">Catatan untuk Client</label>
                                                <input id="tahap-catatan-{{ $prog->id }}" type="text" name="catatan" value="{{ $isEditing ? old('catatan', $prog->catatan) : $prog->catatan }}" class="form-input" placeholder="Opsional">
                                            </div>
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="submit" class="btn-primary py-1.5">Simpan</button>
                                            <button type="button" class="btn-secondary py-1.5" data-stage-edit-toggle="{{ $prog->id }}">Batal</button>
                                        </div>
                                    </form>
                                </div>

                                <div class="flex items-center shrink-0">
                                    <button type="button" class="p-2 text-slate-500 hover:text-slate-900 hover:bg-slate-100 rounded-lg transition-colors"
                                            data-stage-edit-toggle="{{ $prog->id }}" aria-controls="stage-edit-{{ $prog->id }}" aria-expanded="{{ $isEditing ? 'true' : 'false' }}"
                                            aria-label="Edit nama dan catatan tahapan {{ $prog->nama_tahapan }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.232-6.232a2.5 2.5 0 113.536 3.536L12.536 16.536 9 17l.464-3.536z"/></svg>
                                    </button>
                                    <form method="POST" action="{{ route('eo.progress.destroy', $prog) }}" data-confirm="Hapus tahapan ini?" data-confirm-detail="Tahapan dan catatannya akan dihapus permanen." data-confirm-label="Hapus tahapan" data-no-busy>
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-2 text-slate-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors" aria-label="Hapus tahapan {{ $prog->nama_tahapan }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                        @endforeach
                    </ol>
                    <p id="progress-reorder-status" class="text-sm text-slate-600 mb-3 min-h-[1.25rem]" aria-live="polite"></p>
                @endif

                {{-- Tambah tahapan --}}
                <form method="POST" action="{{ route('eo.events.progress.store', $event) }}" class="border border-dashed border-slate-300 rounded-xl p-4 space-y-3">
                    @csrf
                    <h3 class="text-sm font-semibold text-slate-900">Tambah tahapan</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label for="new-tahap-nama" class="sr-only">Nama tahapan</label>
                            <input id="new-tahap-nama" type="text" name="nama_tahapan" class="form-input" placeholder="Nama tahapan, mis. Produksi race pack" required>
                        </div>
                        <div>
                            <label for="new-tahap-status" class="sr-only">Status</label>
                            <select id="new-tahap-status" name="status_tahapan" class="form-input">
                                <option value="Pending" @selected(old('status_tahapan', 'Pending') === 'Pending')>Pending</option>
                                <option value="In Progress" @selected(old('status_tahapan') === 'In Progress')>In Progress</option>
                                <option value="Done" @selected(old('status_tahapan') === 'Done')>Done</option>
                            </select>
                        </div>
                        <div>
                            <label for="new-tahap-catatan" class="sr-only">Catatan</label>
                            <input id="new-tahap-catatan" type="text" name="catatan" class="form-input" placeholder="Catatan (opsional)">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Tambah tahapan</button>
                </form>
            </section>

            </div>

            <div role="tabpanel" id="panel-peserta" aria-labelledby="tab-peserta" class="space-y-6" hidden>
            <x-race-pace :pace="$pace" />
            {{-- Kategori lomba --}}
            <section class="card" aria-labelledby="h-kategori">
                <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
                    <h2 id="h-kategori" class="text-lg font-bold text-slate-900">Kategori lomba dan peserta</h2>
                    <div class="flex gap-2">
                        <a href="{{ route('eo.events.peserta', $event) }}" class="btn-secondary">Lihat peserta</a>
                        <a href="{{ route('eo.events.upload-csv', $event) }}" class="btn-primary">Unggah CSV peserta</a>
                    </div>
                </div>
                @if($event->kategoriLomba->isEmpty())
                    <p class="text-slate-600 text-sm py-6 text-center">Client belum menentukan kategori lomba.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-slate-600 border-b border-slate-200">
                                    <th scope="col" class="pb-2 pr-4 font-semibold">Kategori</th>
                                    <th scope="col" class="pb-2 pr-4 font-semibold text-right">Terdaftar</th>
                                    <th scope="col" class="pb-2 pr-4 font-semibold text-right hidden sm:table-cell">Kuota</th>
                                    <th scope="col" class="pb-2 font-semibold w-1/3">Terisi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 tabular-nums">
                                @foreach($kategoriStats as $kat)
                                <tr>
                                    <td class="py-2.5 pr-4 font-semibold text-slate-900">{{ $kat['nama'] }}</td>
                                    <td class="py-2.5 pr-4 text-right text-slate-800 whitespace-nowrap">{{ $kat['terdaftar'] }}<span class="sm:hidden text-slate-500"> / {{ $kat['kuota'] }}</span></td>
                                    <td class="py-2.5 pr-4 text-right text-slate-600 hidden sm:table-cell">{{ $kat['kuota'] }}</td>
                                    <td class="py-2.5">
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden hidden sm:block">
                                                <div class="h-2 rounded-full {{ $kat['persen'] >= 90 ? 'bg-accent-500' : 'bg-primary-600' }}" style="width: {{ $kat['persen'] }}%"></div>
                                            </div>
                                            <span class="text-xs font-semibold w-12 text-right {{ $kat['persen'] >= 90 ? 'text-accent-700' : 'text-slate-700' }}">{{ $kat['persen'] }}%</span>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Ringkasan demografi --}}
            @if($stats['jumlah_peserta'] > 0)
            <section class="card" aria-labelledby="h-demografi">
                <h2 id="h-demografi" class="text-lg font-bold text-slate-900 mb-4">Ringkasan peserta</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                    <div>
                        <h3 class="font-semibold text-slate-800 mb-2">Gender</h3>
                        <dl class="divide-y divide-slate-100 border-y border-slate-100">
                            @foreach($stats['gender'] as $g => $c)
                            <div class="flex items-center justify-between py-2">
                                <dt class="text-slate-700">{{ $g === 'L' ? 'Laki-laki' : 'Perempuan' }}</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ $c }}</dd>
                            </div>
                            @endforeach
                        </dl>
                    </div>
                    <div>
                        <h3 class="font-semibold text-slate-800 mb-2">Per kategori</h3>
                        <dl class="divide-y divide-slate-100 border-y border-slate-100">
                            @foreach($kategoriStats as $kat)
                            <div class="flex items-center justify-between py-2">
                                <dt class="text-slate-700">{{ $kat['nama'] }}</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ $kat['terdaftar'] }}</dd>
                            </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
            </section>
            @else
            <section class="card border-dashed flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-bold text-slate-900">Belum ada data peserta</h2>
                    <p class="text-sm text-slate-600 mt-1">Pakai tombol Unggah CSV peserta di atas agar Client bisa melihat demografi dan pendapatan.</p>
                </div>
            </section>
            @endif
            </div>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6 min-w-0">
            <section class="card" aria-labelledby="h-client">
                <h2 id="h-client" class="font-bold text-slate-900 mb-4">Client</h2>
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 bg-slate-900 rounded-xl flex items-center justify-center text-white font-bold text-sm shrink-0" aria-hidden="true">
                        {{ strtoupper(substr($event->client->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900 text-sm truncate">{{ $event->client->name }}</p>
                        <p class="text-sm text-slate-600 truncate">{{ $event->client->email }}</p>
                    </div>
                </div>
                @if($event->client->clientProfile)
                <dl class="mt-4 pt-4 border-t border-slate-100 space-y-3 text-sm">
                    @if($event->client->clientProfile->nama_instansi)
                    <div>
                        <dt class="text-slate-600">Instansi</dt>
                        <dd class="font-semibold text-slate-900">{{ $event->client->clientProfile->nama_instansi }}</dd>
                    </div>
                    @endif
                    @if($event->client->clientProfile->no_hp)
                    <div>
                        <dt class="text-slate-600">Nomor HP</dt>
                        <dd class="font-semibold text-slate-900"><a href="tel:{{ $event->client->clientProfile->no_hp }}" class="hover:underline">{{ $event->client->clientProfile->no_hp }}</a></dd>
                    </div>
                    @endif
                </dl>
                @endif
                <a href="{{ route('eo.users.show', $event->client) }}" class="mt-4 btn-secondary w-full">Riwayat Client ini</a>
            </section>

            <x-race-info :event="$event">
                <x-slot:actions>
                    <button type="button" class="btn-secondary py-1.5 px-3" onclick="document.getElementById('dialog-info-lomba').showModal()">Ubah</button>
                </x-slot:actions>
                @if($event->file_tor)
                <a href="{{ route('events.tor.download', $event) }}" target="_blank" class="btn-secondary w-full mt-5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Unduh dokumen TOR
                </a>
                @else
                <p class="text-sm text-slate-600 mt-4">Client tidak melampirkan TOR.</p>
                @endif
            </x-race-info>
            @include('eo.events.partials.race-detail-dialog')
        </aside>
    </div>

    {{-- Drawer: Pesan Client --}}
    <x-drawer id="drawer-chat-client" title="Diskusi dengan Client" :subtitle="$event->messages->count() . ' pesan'" accent="primary">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </x-slot:icon>
        @include('eo.events.partials.chat-panel')
    </x-drawer>
</div>

@push('scripts')
<script>
// ── Status form: require reason when rejecting from In Progress ─────────
(function () {
    const form = document.getElementById('eo-status-form');
    const select = document.getElementById('eo-status-select');
    const reasonInput = document.getElementById('eo-reject-reason');
    const modal = document.getElementById('reject-modal');
    const modalReason = document.getElementById('reject-modal-reason');
    const rejectForm = document.getElementById('reject-form');

    if (!form || !select) return;

    form.addEventListener('submit', function (e) {
        if (select.value !== 'Rejected') {
            if (reasonInput) reasonInput.value = '';
            return;
        }

        e.preventDefault();
        if (modal) {
            if (rejectForm) {
                rejectForm.dataset.mode = 'status-update';
            }
            modal.classList.remove('hidden');
            modalReason?.focus();
        }
    });

    if (rejectForm) {
        rejectForm.addEventListener('submit', function (e) {
            if (rejectForm.dataset.mode !== 'status-update') return;

            e.preventDefault();
            const reason = (modalReason?.value || '').trim();
            if (reason.length < 10) {
                modalReason?.setCustomValidity('Alasan penolakan minimal 10 karakter.');
                modalReason?.reportValidity();
                return;
            }
            modalReason?.setCustomValidity('');
            if (reasonInput) reasonInput.value = reason;
            select.value = 'Rejected';
            rejectForm.dataset.mode = '';
            modal?.classList.add('hidden');
            form.submit();
        });
    }
})();
</script>
<script>
// ── Drawer open/close ───────────────────────────────────────────────────
(function () {
    function openDrawer(id) {
        const root = document.getElementById(id);
        if (!root) return;
        root.classList.remove('hidden');
        requestAnimationFrame(() => {
            root.querySelector('.drawer-panel')?.classList.remove('translate-x-full');
        });
        document.body.style.overflow = 'hidden';
        if (id === 'drawer-chat-client') {
            setTimeout(() => document.getElementById('eo-msg-input')?.focus(), 250);
        }
    }

    function closeDrawer(id) {
        const root = document.getElementById(id);
        if (!root) return;
        root.querySelector('.drawer-panel')?.classList.add('translate-x-full');
        setTimeout(() => {
            root.classList.add('hidden');
            if (!document.querySelector('.drawer-root:not(.hidden)')) {
                document.body.style.overflow = '';
            }
        }, 200);
    }

    window.openDrawer = openDrawer;
    window.closeDrawer = closeDrawer;

    document.addEventListener('click', function (e) {
        const openBtn = e.target.closest('[data-drawer-open]');
        if (openBtn) {
            e.preventDefault();
            openDrawer(openBtn.dataset.drawerOpen);
            return;
        }
        const closeBtn = e.target.closest('[data-drawer-close]');
        if (closeBtn) {
            e.preventDefault();
            closeDrawer(closeBtn.dataset.drawerClose);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('.drawer-root:not(.hidden)').forEach(el => closeDrawer(el.id));
    });

    @if($firstUnreadId || request('open') === 'chat')
    document.addEventListener('DOMContentLoaded', function () {
        openDrawer('drawer-chat-client');
    });
    @endif
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list   = document.getElementById('progress-sortable');
    const status = document.getElementById('progress-reorder-status');
    if (!list) return;

    // Tombol Edit/Batal: tampilkan atau sembunyikan form nama & catatan.
    list.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-stage-edit-toggle]');
        if (!btn) return;
        const id = btn.dataset.stageEditToggle;
        const form = document.getElementById('stage-edit-' + id);
        const opener = list.querySelector(`[aria-controls="stage-edit-${id}"]`);
        const open = form.classList.toggle('hidden') === false;
        opener?.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) form.querySelector('input[name="nama_tahapan"]')?.focus();
        else opener?.focus();
    });

    // Status tahapan tersimpan otomatis saat dipilih.
    list.addEventListener('change', async function (e) {
        const radio = e.target;
        const group = radio.closest('.stage-status');
        if (!group || radio.type !== 'radio') return;
        const item = group.closest('.progress-item');
        const name = item.querySelector('[data-stage-name]');
        const prev = group.dataset.saved || [...group.querySelectorAll('input')].find(i => i.defaultChecked)?.value;
        group.setAttribute('aria-busy', 'true');
        if (status) status.textContent = 'Menyimpan status…';
        try {
            const res = await fetch(group.dataset.url, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ status_tahapan: radio.value }),
            });
            if (!res.ok) throw new Error();
            const data = await res.json();
            group.dataset.saved = radio.value;
            name?.classList.toggle('line-through', radio.value === 'Done');
            name?.classList.toggle('decoration-slate-400', radio.value === 'Done');
            const stat = document.getElementById('stat-tahapan-done');
            if (stat) stat.textContent = data.done;
            const tabCount = document.querySelector('#tab-tahapan .num');
            if (tabCount) tabCount.textContent = `${data.done}/${data.total}`;
            if (status) status.textContent = `Status "${name?.textContent.trim()}" disimpan: ${radio.nextElementSibling.textContent.trim()}.`;
        } catch (_) {
            const back = group.querySelector(`input[value="${prev}"]`);
            if (back) back.checked = true;
            if (status) status.textContent = 'Status gagal disimpan. Periksa koneksi lalu coba lagi.';
        } finally {
            group.removeAttribute('aria-busy');
        }
    });

    if (typeof Sortable === 'undefined') return;

    function refreshNumbers() {
        list.querySelectorAll('.progress-item').forEach((item, i) => {
            const n = item.querySelector('.progress-number');
            if (n) n.textContent = i + 1;
        });
    }

    function saveOrder() {
        const order = Array.from(list.querySelectorAll('.progress-item')).map(el => el.dataset.id);
        if (status) status.textContent = 'Menyimpan urutan...';
        fetch("{{ route('eo.events.progress.reorder', $event) }}", {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ order })
        })
        .then(r => { if (!r.ok) throw new Error(); return r.json(); })
        .then(() => { if (status) status.textContent = 'Urutan tersimpan.'; })
        .catch(() => { if (status) status.textContent = 'Gagal menyimpan urutan. Coba muat ulang halaman.'; });
    }

    new Sortable(list, {
        animation: 150,
        handle: '.drag-handle',
        ghostClass: 'bg-primary-50',
        onEnd: function () { refreshNumbers(); saveOrder(); }
    });
});
</script>

<script>
// ── AJAX Chat Real-time (EO) ────────────────────────────────────────────
(function () {
    const msgBody  = document.getElementById('eo-msg-chat-body');
    const msgForm  = document.getElementById('eo-msg-form');
    const msgInput = document.getElementById('eo-msg-input');
    const msgBtn   = document.getElementById('eo-msg-btn');
    const msgFile  = document.getElementById('eo-msg-file');
    const fileBtn  = document.getElementById('eo-msg-file-btn');
    const filePreview = document.getElementById('eo-msg-file-preview');
    const fileName = document.getElementById('eo-msg-file-name');
    const fileRemove = document.getElementById('eo-msg-file-remove');
    const errorText = document.getElementById('eo-msg-error');

    if (!msgBody || !msgForm) return;

    const fetchUrl  = '{{ route("eo.messages.fetch", $event) }}';
    const storeUrl  = '{{ route("eo.messages.store", $event) }}';
    const destroyUrlTemplate = '{{ route("eo.messages.destroy", ["event" => $event, "message" => "__ID__"]) }}';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                    || '{{ csrf_token() }}';

    let lastId = {{ $event->messages->last()?->id ?? 0 }};
    let since = new Date().toISOString();

    function isAtBottom() {
        return msgBody.scrollHeight - msgBody.scrollTop - msgBody.clientHeight < 60;
    }

    function scrollToBottom() {
        msgBody.scrollTop = msgBody.scrollHeight;
    }

    function escapeHtml(value) {
        const element = document.createElement('div');
        element.textContent = value ?? '';
        return element.innerHTML;
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 KB';
        return bytes < 1048576
            ? `${(bytes / 1024).toFixed(1)} KB`
            : `${(bytes / 1048576).toFixed(1)} MB`;
    }

    function attachmentMarkup(msg) {
        if (!msg.attachment_url) return '';

        const url = escapeHtml(msg.attachment_url);
        const name = escapeHtml(msg.attachment_name || 'Lampiran');
        const margin = msg.isi_pesan ? 'mb-2' : '';

        if (msg.attachment_is_image) {
            return `<a href="${url}" target="_blank" rel="noopener" class="block ${margin}">
                <img src="${url}" alt="${name}" class="max-w-full max-h-64 rounded-xl object-contain bg-black/5">
            </a>`;
        }

        const fileBackground = msg.is_me ? 'bg-white/15' : 'bg-slate-100';
        return `<a href="${url}" class="block ${margin}">
            <span class="flex items-center gap-2 rounded-xl px-3 py-2 ${fileBackground}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.2 7.8l-6.4 6.4a2 2 0 102.8 2.8l7.1-7.1a4 4 0 10-5.7-5.7L5.9 11.3a6 6 0 108.5 8.5l5.7-5.7"/>
                </svg>
                <span class="min-w-0">
                    <span class="block truncate font-semibold">${name}</span>
                    <span class="block text-xs opacity-75">${formatBytes(msg.attachment_size)}</span>
                </span>
            </span>
        </a>`;
    }

    function bubbleClasses(msg) {
        if (msg.is_deleted) {
            return msg.is_me
                ? 'msg-bubble px-4 py-3 text-sm leading-relaxed shadow-xs break-words bg-primary-600/70 text-white/80 italic rounded-2xl rounded-br-sm'
                : 'msg-bubble px-4 py-3 text-sm leading-relaxed shadow-xs break-words bg-white text-slate-500 italic rounded-2xl rounded-bl-sm border border-slate-200';
        }

        return msg.is_me
            ? 'msg-bubble px-4 py-3 text-sm leading-relaxed shadow-xs break-words bg-primary-600 text-white rounded-2xl rounded-br-sm'
            : 'msg-bubble px-4 py-3 text-sm leading-relaxed shadow-xs break-words bg-white text-slate-800 rounded-2xl rounded-bl-sm border border-slate-200';
    }

    function bubbleBody(msg) {
        if (msg.is_deleted) {
            return '<div>Pesan dihapus</div>';
        }

        const messageText = msg.isi_pesan
            ? `<div>${escapeHtml(msg.isi_pesan)}</div>`
            : '';

        return `${attachmentMarkup(msg)}${messageText}`;
    }

    function deleteButton(msg) {
        if (!msg.is_me || msg.is_deleted) return '';
        return `<button type="button" class="msg-delete-btn text-xs text-slate-500 hover:text-red-500 px-1 transition-colors" data-msg-id="${msg.id}">Hapus</button>`;
    }

    function buildBubble(msg) {
        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-end gap-2 ' + (msg.is_me ? 'flex-row-reverse' : '');
        wrapper.dataset.msgId = msg.id;

        const senderName = escapeHtml(msg.pengirim_name);
        const avatarChar = escapeHtml(msg.pengirim_name.charAt(0).toUpperCase());
        const avatarColor = msg.is_me ? 'bg-primary-600' : 'bg-slate-500';

        wrapper.innerHTML = `
            <div class="w-8 h-8 rounded-full shrink-0 flex items-center justify-center text-white text-xs font-bold shadow-xs ${avatarColor}">
                ${avatarChar}
            </div>
            <div class="min-w-0 max-w-[75%] space-y-1">
                <p class="text-xs text-slate-500 ${msg.is_me ? 'text-right' : ''} px-1">
                    ${msg.is_me ? 'Anda' : senderName}, ${escapeHtml(msg.time)}
                </p>
                <div class="${bubbleClasses(msg)}">
                    ${bubbleBody(msg)}
                </div>
                ${deleteButton(msg)}
            </div>`;

        return wrapper;
    }

    function markBubbleDeleted(wrapper, msg) {
        const bubble = wrapper.querySelector('.msg-bubble');
        if (bubble) {
            bubble.className = bubbleClasses(msg);
            bubble.innerHTML = bubbleBody(msg);
        }
        wrapper.querySelector('.msg-delete-btn')?.remove();
    }

    function upsertMessages(messages) {
        if (!messages.length) return;
        const empty = document.getElementById('eo-empty-msg');
        if (empty) empty.remove();

        const shouldScroll = isAtBottom();
        messages.forEach(msg => {
            const existing = msgBody.querySelector(`[data-msg-id="${msg.id}"]`);
            if (existing) {
                if (msg.is_deleted) {
                    markBubbleDeleted(existing, msg);
                }
                return;
            }

            if (msg.id <= lastId && !msg.is_deleted) return;
            msgBody.appendChild(buildBubble(msg));
            lastId = Math.max(lastId, msg.id);
        });
        if (shouldScroll) scrollToBottom();
    }

    async function poll() {
        try {
            const res = await fetch(`${fetchUrl}?after_id=${lastId}&since=${encodeURIComponent(since)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            since = new Date().toISOString();
            upsertMessages(data);
            return Array.isArray(data) && data.length > 0;
        } catch (_) { return false; }
    }

    const firstUnread = document.getElementById('eo-msg-first-unread');
    if (firstUnread) {
        firstUnread.scrollIntoView({ block: 'start' });
        firstUnread.style.transition = 'background 1s ease';
        firstUnread.style.background = 'rgba(242,98,15,0.10)';
        firstUnread.style.borderRadius = '12px';
        setTimeout(() => { firstUnread.style.background = ''; }, 2500);
    } else {
        scrollToBottom();
    }

    const poller = rfPoller(poll);

    function showError(message) {
        errorText.textContent = message;
        errorText.classList.toggle('hidden', !message);
    }

    function clearFile() {
        msgFile.value = '';
        fileName.textContent = '';
        filePreview.classList.add('hidden');
        filePreview.classList.remove('flex');
    }

    fileBtn.addEventListener('click', () => msgFile.click());
    fileRemove.addEventListener('click', clearFile);
    msgFile.addEventListener('change', function () {
        const file = msgFile.files[0];
        showError('');
        if (!file) {
            clearFile();
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            clearFile();
            showError('Ukuran lampiran maksimal 10 MB.');
            return;
        }
        fileName.textContent = `${file.name} (${formatBytes(file.size)})`;
        filePreview.classList.remove('hidden');
        filePreview.classList.add('flex');
    });

    msgInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            msgForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    msgBody.addEventListener('click', async function (e) {
        const btn = e.target.closest('.msg-delete-btn');
        if (!btn) return;

        const messageId = btn.dataset.msgId;
        if (!messageId) return;
        if (!(await rfConfirm('Hapus pesan ini?', { detail: 'Pesan akan hilang untuk semua orang di percakapan ini.', label: 'Hapus pesan' }))) return;

        btn.disabled = true;
        try {
            const res = await fetch(destroyUrlTemplate.replace('__ID__', messageId), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (res.ok) {
                const msg = await res.json();
                upsertMessages([msg]);
            } else {
                showError('Pesan gagal dihapus. Silakan coba lagi.');
                btn.disabled = false;
            }
        } catch (_) {
            showError('Koneksi bermasalah. Silakan coba lagi.');
            btn.disabled = false;
        }
    });

    msgForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const text = msgInput.value.trim();
        const file = msgFile.files[0];
        if (!text && !file) return;

        msgInput.disabled = true;
        msgFile.disabled  = true;
        fileBtn.disabled  = true;
        msgBtn.disabled   = true;
        showError('');

        try {
            const formData = new FormData();
            if (text) formData.append('isi_pesan', text);
            if (file) formData.append('attachment', file);

            const res = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });

            if (res.ok) {
                const msg = await res.json();
                upsertMessages([msg]);
                poller.kick();
                msgInput.value = '';
                msgInput.style.height = 'auto';
                clearFile();
            } else if (res.status === 422) {
                const data = await res.json();
                showError(Object.values(data.errors || {}).flat()[0] || 'Lampiran tidak valid.');
            } else {
                showError('Pesan gagal dikirim. Silakan coba lagi.');
            }
        } catch (_) {
            showError('Koneksi bermasalah. Silakan coba lagi.');
        }

        msgInput.disabled = false;
        msgFile.disabled  = false;
        fileBtn.disabled  = false;
        msgBtn.disabled   = false;
        msgInput.focus();
    });
})();
</script>
@endpush
@endsection
