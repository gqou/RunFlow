@extends('layouts.app')
@section('title', $event->nama_event)
@section('nav_dashboard', 'active')

@section('content')
<div class="space-y-6">

    @php
        $totalKuota = $kategoriStats->sum('kuota');
        $capaiTarget = $event->target_peserta > 0
            ? min(100, round(($stats['jumlah_peserta'] / $event->target_peserta) * 100, 1))
            : 0;
        $progressTotal = $event->progress->count();
        $progressDone = $event->progress->where('status_tahapan', 'Done')->count();
        $daysUntil = (int) now()->startOfDay()->diffInDays($event->tanggal_event, false);
        $isActive = !in_array($event->status_event, ['Completed', 'Rejected']);
    @endphp

    <x-page-header :title="$event->nama_event" :back="route('client.dashboard')" back-label="Kembali ke dashboard">
        <span class="num text-base font-bold text-slate-900 px-1.5 border border-slate-900 rounded-sm leading-tight" title="Nomor event">{{ $event->nomorBib() }}</span>
        <span>{{ $event->kategori_event }}</span>
        @if($event->lokasi)<span>{{ $event->lokasi }}</span>@endif
        <span>{{ $event->tanggal_event->locale('id')->translatedFormat('l, d F Y') }}</span>
        @include('components.status-badge', ['status' => $event->status_event])
        <x-slot:actions>
            <button type="button" data-drawer-open="drawer-chat-ai" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                Tanya AI
            </button>
            <button type="button" data-drawer-open="drawer-chat-eo" class="btn-primary relative">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                Diskusi dengan EO
                @if($firstUnreadId)
                    <span class="absolute -top-1 -right-1 w-3 h-3 bg-accent-500 border-2 border-white rounded-full"></span>
                    <span class="sr-only">(ada pesan baru)</span>
                @endif
            </button>
        </x-slot:actions>
    </x-page-header>

    @if($event->isRejected() && $event->alasan_penolakan)
    <div class="bg-white border border-slate-200 border-l-4 border-l-red-600 rounded-xl px-4 py-3 text-sm text-slate-800" role="alert">
        <p class="font-semibold">Pengajuan ditolak EO</p>
        <p class="mt-1 text-slate-700">{{ $event->alasan_penolakan }}</p>
        @if($event->ditinjau_pada)
            <p class="text-xs text-slate-500 mt-2">Ditolak pada {{ $event->ditinjau_pada->locale('id')->translatedFormat('d M Y, H.i') }}</p>
        @endif
    </div>
    @endif

    @if($event->isPending())
    <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl px-4 py-3 text-sm text-slate-800">
        <p class="font-semibold">Menunggu persetujuan EO</p>
        <p class="mt-1 text-slate-700">Data peserta dan analitik akan muncul setelah EO menyetujui event ini dan mengunggah data peserta.</p>
    </div>
    @endif

    @if($isIncompleteData)
    <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl px-4 py-3 text-sm text-slate-800">
        Data peserta belum diunggah EO, jadi analitik belum bisa ditampilkan.
    </div>
    @endif

    {{-- Angka utama --}}
    <dl class="grid grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-2xl overflow-hidden divide-x divide-y lg:divide-y-0 divide-slate-200">
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Peserta terdaftar</dt>
            <dd class="mt-1 flex items-baseline gap-1.5">
                <span class="num text-4xl font-bold text-slate-900">{{ number_format($stats['jumlah_peserta'], 0, ',', '.') }}</span>
                <span class="num text-lg font-semibold text-slate-500">/ {{ number_format($event->target_peserta, 0, ',', '.') }}</span>
            </dd>
            <div class="mt-2 h-1.5 bg-slate-100 rounded-full overflow-hidden" role="img" aria-label="{{ $capaiTarget }}% dari target">
                <div class="h-full bg-primary-600 rounded-full" style="width: {{ $capaiTarget }}%"></div>
            </div>
            <p class="text-xs text-slate-600 mt-1">{{ $capaiTarget }}% dari target</p>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Tahapan selesai</dt>
            <dd class="mt-1 flex items-baseline gap-1.5">
                <span class="num text-4xl font-bold text-slate-900">{{ $progressDone }}</span>
                <span class="num text-lg font-semibold text-slate-500">/ {{ $progressTotal }}</span>
            </dd>
            <div class="mt-2 flex gap-0.5" role="img" aria-label="{{ $progressDone }} dari {{ $progressTotal }} tahapan selesai">
                @if($progressTotal > 0)
                    @for($i = 0; $i < $progressTotal; $i++)
                        <div class="h-1.5 flex-1 first:rounded-l-full last:rounded-r-full {{ $i < $progressDone ? 'bg-primary-600' : 'bg-slate-200' }}"></div>
                    @endfor
                @else
                    <div class="h-1.5 flex-1 rounded-full bg-slate-200"></div>
                @endif
            </div>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Kategori lomba</dt>
            <dd class="num text-4xl font-bold text-slate-900 mt-1">{{ $event->kategoriLomba->count() }}</dd>
            <p class="text-xs text-slate-600 mt-1">Total kuota {{ number_format($totalKuota, 0, ',', '.') }}</p>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Menuju race day</dt>
            <x-race-countdown :event="$event" />
        </div>
    </dl>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 min-w-0" data-tabs data-tabs-default="ringkasan">
            <div role="tablist" aria-label="Bagian event" class="flex overflow-x-auto overflow-y-hidden border-b border-slate-200 mb-6">
                <x-tab-button name="ringkasan">Ringkasan</x-tab-button>
                <x-tab-button name="peserta" :count="number_format($stats['jumlah_peserta'], 0, ',', '.')">Peserta</x-tab-button>
                <x-tab-button name="pendapatan">Pendapatan</x-tab-button>
            </div>

            <div role="tabpanel" id="panel-ringkasan" aria-labelledby="tab-ringkasan" class="space-y-6">
            @if($event->isCompleted())
                <x-finisher-sheet :event="$event" />
            @else
                <x-race-pace :pace="$pace" />
            @endif

            {{-- Tahapan penyelenggaraan --}}
            <section class="card" aria-labelledby="h-tahapan">
                <div class="flex items-baseline justify-between mb-5">
                    <h2 id="h-tahapan" class="text-lg font-bold text-slate-900">Tahapan penyelenggaraan</h2>
                    @if($progressTotal > 0)
                        <span class="text-sm text-slate-600 tabular-nums">{{ $progressDone }} dari {{ $progressTotal }} selesai</span>
                    @endif
                </div>
                @if($event->progress->isEmpty())
                    <p class="text-slate-600 text-sm py-6 text-center">EO belum menambahkan tahapan.</p>
                @else
                    <x-race-route :progress="$event->progress" :days-until="$isActive ? $daysUntil : null" class="mb-5" />
                    <ol class="space-y-2">
                        @foreach($event->progress->sortBy('urutan')->values() as $n => $prog)
                        @php $done = $prog->status_tahapan === 'Done'; @endphp
                        <li class="flex items-start gap-3 p-3 rounded-xl border {{ $done ? 'bg-white border-slate-200' : 'bg-slate-50 border-dashed border-slate-300' }}">
                            <span class="num w-9 shrink-0 text-center text-base font-bold leading-6 {{ $done ? 'text-slate-900' : 'text-slate-400' }}"><span class="sr-only">Checkpoint </span>CP{{ $n + 1 }}</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <p class="text-sm font-semibold text-slate-900">{{ $prog->nama_tahapan }}</p>
                                    @include('components.status-badge', ['status' => $prog->status_tahapan])
                                </div>
                                @if($prog->catatan)
                                    <p class="text-sm text-slate-600 mt-1">{{ $prog->catatan }}</p>
                                @endif
                            </div>
                        </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- Kategori lomba + kuota --}}
            <section class="card" aria-labelledby="h-kategori">
                <h2 id="h-kategori" class="text-lg font-bold text-slate-900 mb-5">Kategori lomba dan kuota</h2>
                @if($kategoriStats->isEmpty())
                    <p class="text-slate-600 text-sm py-6 text-center">Belum ada kategori lomba untuk event ini.</p>
                @else
                    <ul class="space-y-4 mb-2">
                        @foreach($kategoriStats as $kat)
                        <li>
                            <div class="flex justify-between items-baseline text-sm mb-1.5">
                                <span class="font-semibold text-slate-900">{{ $kat['nama'] }}</span>
                                <span class="text-slate-600 tabular-nums">{{ $kat['terdaftar'] }} / {{ $kat['kuota'] }} <span class="font-semibold {{ $kat['persen'] >= 90 ? 'text-accent-700' : 'text-slate-800' }}">({{ $kat['persen'] }}%)</span></span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                <div class="h-2 rounded-full {{ $kat['persen'] >= 90 ? 'bg-accent-500' : 'bg-primary-600' }}" style="width: {{ $kat['persen'] }}%"></div>
                            </div>
                            @if($kat['persen'] >= 90)
                                <p class="text-xs text-accent-700 mt-1.5 font-medium">Kuota hampir penuh, sisa {{ $kat['sisa'] }} slot</p>
                            @endif
                        </li>
                        @endforeach
                    </ul>

                    @if($analyticsReady)
                    <div class="h-64 mt-6" role="img" aria-label="Grafik peserta terdaftar dibanding kuota per kategori">
                        <canvas id="chartKategoriLomba"></canvas>
                    </div>
                    @endif
                @endif
            </section>

            {{-- Review EO --}}
            @if($event->isCompleted())
            <section class="card" aria-labelledby="h-review">
                <h2 id="h-review" class="text-lg font-bold text-slate-900 mb-4">Penilaian untuk EO</h2>
                @if($event->review)
                    <div class="border border-slate-200 rounded-xl p-4">
                        <p class="flex items-baseline gap-1.5">
                            <span class="num text-4xl font-bold text-slate-900">{{ $event->review->rating }}</span>
                            <span class="num text-lg font-semibold text-slate-500">/ 5</span>
                        </p>
                        @if($event->review->komentar)
                            <p class="text-sm text-slate-700 mt-2">{{ $event->review->komentar }}</p>
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('client.events.review.store', $event) }}" class="space-y-4">
                        @csrf
                        <fieldset>
                            <legend class="form-label">Nilai kinerja EO <span class="text-red-600" aria-hidden="true">*</span></legend>
                            <p class="text-xs text-slate-600 mb-2">1 = sangat kurang, 5 = sangat baik</p>
                            <div class="flex gap-2">
                                @for($i = 1; $i <= 5; $i++)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="rating" value="{{ $i }}" class="peer sr-only" @checked(old('rating') == $i) required>
                                        <span class="num inline-flex items-center justify-center w-11 h-11 rounded-xl border border-slate-300 text-xl font-bold text-slate-600 peer-checked:bg-slate-900 peer-checked:text-white peer-checked:border-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 hover:border-slate-500 transition">{{ $i }}</span>
                                    </label>
                                @endfor
                            </div>
                            @error('rating')
                                <p class="text-sm text-red-700 mt-1">{{ $message }}</p>
                            @enderror
                        </fieldset>
                        <div>
                            <label for="komentar" class="form-label">Komentar <span class="font-normal text-slate-500">(opsional)</span></label>
                            <textarea id="komentar" name="komentar" rows="3" maxlength="1000" class="form-input" placeholder="Apa yang berjalan baik, dan apa yang perlu diperbaiki?">{{ old('komentar') }}</textarea>
                        </div>
                        <button type="submit" class="btn-primary">Kirim penilaian</button>
                    </form>
                @endif
            </section>
            @endif
            </div>

            <div role="tabpanel" id="panel-peserta" aria-labelledby="tab-peserta" class="space-y-6" hidden>
            {{-- Demografi peserta --}}
            @if($analyticsReady)
            <section class="card" aria-labelledby="h-demografi">
                <h2 id="h-demografi" class="text-lg font-bold text-slate-900">Demografi peserta</h2>
                <p class="text-sm text-slate-600 mt-1 mb-6">{{ $stats['jumlah_peserta'] }} peserta terdaftar</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 mb-4">Gender</h3>
                        <div class="relative w-full max-w-[14rem] h-52 mx-auto">
                            <canvas id="chartGender" role="img" aria-label="Grafik distribusi gender"></canvas>
                        </div>
                        @php
                            $genderTotal = is_array($stats['gender'])
                                ? array_sum($stats['gender'])
                                : collect($stats['gender'])->sum();
                        @endphp
                        <ul class="flex justify-center gap-8 mt-4">
                            @foreach($stats['gender'] as $gender => $count)
                            @php $pct = $genderTotal > 0 ? round($count / $genderTotal * 100) : 0; @endphp
                            <li class="text-center">
                                <span class="flex items-center gap-1.5 justify-center text-sm text-slate-700">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $gender === 'L' ? '#34528f' : '#0d9488' }}" aria-hidden="true"></span>
                                    {{ $gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                </span>
                                <span class="num block text-2xl font-bold text-slate-900 mt-0.5">{{ $count }}</span>
                                <span class="block text-xs text-slate-600">{{ $pct }}%</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 mb-4">Kelompok usia</h3>
                        <div class="relative h-52">
                            <canvas id="chartUsia" role="img" aria-label="Grafik jumlah peserta per kelompok usia"></canvas>
                        </div>
                    </div>
                </div>
            </section>
            @endif
            @unless($analyticsReady)
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-12 px-6">
                <p class="text-slate-900 font-bold mb-1">Belum ada data peserta</p>
                <p class="text-sm text-slate-600">Angka di sini muncul setelah EO mengunggah data peserta. Tanyakan lewat Diskusi dengan EO kalau perlu.</p>
            </div>
            @endunless
            </div>

            <div role="tabpanel" id="panel-pendapatan" aria-labelledby="tab-pendapatan" class="space-y-6" hidden>
            {{-- Pendapatan --}}
            @if($analyticsReady)
            <section class="card" aria-labelledby="h-revenue">
                <h2 id="h-revenue" class="text-lg font-bold text-slate-900">Pendapatan pendaftaran</h2>
                <p class="text-sm text-slate-600 mt-1 mb-5">Dari {{ $stats['jumlah_peserta'] }} peserta terdaftar</p>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                    <div class="border border-slate-200 rounded-xl px-4 py-3">
                        <dt class="text-sm text-slate-600">Total pendapatan</dt>
                        <dd class="num text-3xl font-bold text-slate-900 mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</dd>
                    </div>
                    <div class="border border-slate-200 rounded-xl px-4 py-3">
                        <dt class="text-sm text-slate-600">Rata-rata per peserta</dt>
                        <dd class="num text-3xl font-bold text-slate-900 mt-1">Rp {{ number_format($rataRataBayar, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                @if($revenueStats->isNotEmpty())
                <div class="overflow-x-auto mb-6">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-slate-600 border-b border-slate-200">
                                <th scope="col" class="pb-2 font-semibold">Kategori</th>
                                <th scope="col" class="pb-2 font-semibold text-right">Peserta</th>
                                <th scope="col" class="pb-2 font-semibold text-right hidden sm:table-cell">Rata-rata</th>
                                <th scope="col" class="pb-2 font-semibold text-right">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 tabular-nums">
                            @foreach($revenueStats as $rev)
                            <tr>
                                <td class="py-2.5 font-semibold text-slate-900">{{ $rev['nama'] }}</td>
                                <td class="py-2.5 text-right text-slate-700">{{ $rev['terdaftar'] }}</td>
                                <td class="py-2.5 text-right text-slate-700 hidden sm:table-cell">Rp {{ number_format($rev['rata_harga'], 0, ',', '.') }}</td>
                                <td class="py-2.5 text-right font-semibold text-slate-900">Rp {{ number_format($rev['revenue'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-slate-900">
                                <th scope="row" class="pt-2.5 text-left font-bold text-slate-900" colspan="2">Total</th>
                                <td class="hidden sm:table-cell" aria-hidden="true"></td>
                                <td class="pt-2.5 text-right font-bold text-slate-900 tabular-nums">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($totalRevenue > 0)
                <div class="h-52" role="img" aria-label="Grafik pendapatan per kategori">
                    <canvas id="chartRevenue"></canvas>
                </div>
                @endif
                @endif
            </section>
            @endif
            @unless($analyticsReady)
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-12 px-6">
                <p class="text-slate-900 font-bold mb-1">Belum ada data pendapatan</p>
                <p class="text-sm text-slate-600">Angka di sini muncul setelah EO mengunggah data peserta. Tanyakan lewat Diskusi dengan EO kalau perlu.</p>
            </div>
            @endunless
            </div>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6 min-w-0">
            @if($daysUntil >= 0 && $isActive)
            <div class="bg-white border border-slate-200 rounded-2xl p-5 flex items-center gap-4">
                <div class="bib shrink-0 min-w-[6.5rem]">
                    <span class="num text-5xl font-bold leading-none">{{ $daysUntil }}</span>
                    <span class="text-xs font-semibold text-slate-600 mt-1">hari lagi</span>
                </div>
                <p class="text-sm text-slate-700">Race day <span class="font-semibold text-slate-900">{{ $event->tanggal_event->locale('id')->translatedFormat('d F Y') }}</span></p>
            </div>
            @endif

            <x-race-info :event="$event">
                @if($event->file_tor)
                <a href="{{ route('events.tor.download', $event) }}" target="_blank" class="btn-secondary w-full mt-5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Unduh dokumen TOR
                </a>
                @endif
            </x-race-info>
        </aside>
    </div>

    {{-- Drawer: Chat EO --}}
    <x-drawer id="drawer-chat-eo" title="Diskusi dengan EO" :subtitle="$event->messages->count() . ' pesan'" accent="primary">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </x-slot:icon>
        @include('client.events.partials.chat-eo-panel')
    </x-drawer>

    {{-- Drawer: AI Insight (Client only) --}}
    <x-drawer id="drawer-chat-ai" title="Asisten AI" subtitle="Tanyakan data peserta dan performa event ini" accent="primary">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
        </x-slot:icon>
        @include('client.events.partials.chat-ai-panel')
    </x-drawer>
</div>

{{-- marked.js + AI markdown style — selalu dimuat --}}
@push('head')
<script src="https://cdn.jsdelivr.net/npm/marked@9.1.6/marked.min.js"></script>
<style>
    .ai-markdown              { overflow-wrap: break-word; }
    .ai-markdown p            { margin-bottom: 0.6rem; line-height: 1.75; }
    .ai-markdown p:last-child { margin-bottom: 0; }
    .ai-markdown strong       { font-weight: 700; color: #0e1b3d; }
    .ai-markdown em           { font-style: italic; color: #0e1b3d; }
    .ai-markdown ul           { list-style: none; margin: 0.5rem 0 0.75rem; padding: 0; }
    .ai-markdown ul li        { position: relative; padding-left: 1rem; margin-bottom: 0.4rem; }
    .ai-markdown ul li::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0.45rem;
        width: 6px; height: 6px;
        background: #34528f; border-radius: 50%;
    }
    .ai-markdown ol           { list-style: none; margin: 0.5rem 0 0.75rem; padding: 0; counter-reset: ai-list; }
    .ai-markdown ol li        { position: relative; padding-left: 1.4rem; margin-bottom: 0.4rem; counter-increment: ai-list; }
    .ai-markdown ol li::before {
        content: counter(ai-list) '.';
        position: absolute;
        left: 0;
        top: 0.05rem;
        font-weight: 700; color: #1f3a75; font-size: 0.75rem;
    }
    .ai-markdown h1, .ai-markdown h2, .ai-markdown h3 {
        font-weight: 700; color: #0e1b3d; margin: 0.8rem 0 0.4rem;
    }
    .ai-markdown h1 { font-size: 1rem; }
    .ai-markdown h2 { font-size: 0.9rem; }
    .ai-markdown h3 { font-size: 0.85rem; }
    .ai-markdown hr { border: none; border-top: 1px dashed #cbd5e1; margin: 0.75rem 0; }
    .ai-markdown code {
        background: #f1f5f9; color: #182f61;
        padding: 0.1rem 0.35rem; border-radius: 4px;
        font-size: 0.8rem; font-family: monospace;
        overflow-wrap: break-word;
    }
    .ai-markdown a { color: #1f3a75; text-decoration: underline; overflow-wrap: break-word; }
</style>
@endpush

@push('scripts')
<script>
// ── Drawer open/close ───────────────────────────────────────────────────
(function () {
    function openDrawer(id) {
        const root = document.getElementById(id);
        if (!root) return;
        document.querySelectorAll('.drawer-root:not(.hidden)').forEach(el => {
            if (el.id !== id) closeDrawer(el.id, false);
        });
        root.classList.remove('hidden');
        requestAnimationFrame(() => {
            root.querySelector('.drawer-panel')?.classList.remove('translate-x-full');
        });
        document.body.style.overflow = 'hidden';
        if (id === 'drawer-chat-eo') {
            setTimeout(() => document.getElementById('msg-input')?.focus(), 250);
        }
        if (id === 'drawer-chat-ai') {
            setTimeout(() => document.getElementById('ai-textarea')?.focus(), 250);
        }
    }

    function closeDrawer(id, restoreScroll = true) {
        const root = document.getElementById(id);
        if (!root) return;
        root.querySelector('.drawer-panel')?.classList.add('translate-x-full');
        setTimeout(() => {
            root.classList.add('hidden');
            if (restoreScroll && !document.querySelector('.drawer-root:not(.hidden)')) {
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
        openDrawer('drawer-chat-eo');
    });
    @endif
})();

// ── Render markdown AI + AJAX submit ────────────────────────────────────
(function () {
    function renderMarkdown(el) {
        if (typeof marked !== 'undefined') {
            el.innerHTML = marked.parse(el.getAttribute('data-raw') || '');
        }
    }

    // Render semua bubble AI yang sudah ada saat load
    if (typeof marked !== 'undefined') {
        marked.setOptions({ breaks: true, gfm: true });
        document.querySelectorAll('.ai-response-content').forEach(renderMarkdown);
    }

    const aiBody   = document.getElementById('ai-chat-body');
    if (aiBody) aiBody.scrollTop = aiBody.scrollHeight;

    // ── AJAX submit ───────────────────────────────────────────────────────
    const form      = document.getElementById('ai-chat-form');
    const ta        = document.getElementById('ai-textarea');
    const submitBtn = document.getElementById('ai-submit-btn');
    const sendIcon  = document.getElementById('ai-send-icon');
    const loadIcon  = document.getElementById('ai-loading-icon');

    if (!form || !ta) return;

    function setLoading(on) {
        ta.disabled         = on;
        submitBtn.disabled  = on;
        sendIcon.classList.toggle('hidden', on);
        loadIcon.classList.toggle('hidden', !on);
    }

    function buildUserBubble(text, initial, time) {
        const wrap = document.createElement('div');
        wrap.className = 'flex items-end gap-2 flex-row-reverse';
        wrap.innerHTML = `
            <div class="w-8 h-8 bg-primary-600 rounded-full shrink-0 flex items-center justify-center text-white text-xs font-bold shadow-xs">
                ${initial}
            </div>
            <div class="max-w-[72%] space-y-1">
                <p class="text-xs text-slate-500 text-right px-1">Anda, ${time}</p>
                <div class="bg-primary-600 text-white px-4 py-3 rounded-2xl rounded-br-sm text-sm leading-relaxed shadow-xs break-words">
                    ${text.replace(/</g,'&lt;').replace(/>/g,'&gt;')}
                </div>
            </div>`;
        return wrap;
    }

    function buildAIBubble(rawJawaban, time) {
        const wrap = document.createElement('div');
        wrap.className = 'flex items-end gap-2';
        wrap.innerHTML = `
            <div class="w-8 h-8 bg-white border border-primary-200 rounded-full shrink-0 flex items-center justify-center shadow-xs">
                <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0 space-y-1">
                <p class="text-xs text-slate-500 px-1">Asisten AI, ${time}</p>
                <div class="bg-white border border-slate-200 px-5 py-4 rounded-2xl rounded-bl-sm shadow-xs min-w-0">
                    <div class="ai-response-content ai-markdown text-sm text-slate-700 leading-relaxed"
                         data-raw=""></div>
                </div>
            </div>`;
        const responseEl = wrap.querySelector('.ai-response-content');
        responseEl.setAttribute('data-raw', rawJawaban);
        renderMarkdown(responseEl);
        return wrap;
    }

    function removeEmptyState() {
        const empty = aiBody?.querySelector('.flex.flex-col.h-full');
        if (empty) empty.remove();
    }

    async function submitAI(e) {
        e.preventDefault();
        const text = ta.value.trim();
        if (!text) return;

        setLoading(true);
        removeEmptyState();

        // Tambahkan bubble user segera
        if (aiBody) {
            const now = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            aiBody.appendChild(buildUserBubble(text, form.dataset.initial || '?', now));
            aiBody.scrollTop = aiBody.scrollHeight;
        }

        try {
            const res = await fetch(form.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.dataset.csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ pertanyaan: text }),
            });

            if (res.status === 429) {
                const info = await res.json().catch(() => ({}));
                const errEl = document.createElement('p');
                errEl.className = 'text-sm text-slate-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2';
                errEl.setAttribute('role', 'alert');
                errEl.textContent = info.message || 'Batas pertanyaan hari ini sudah habis.';
                aiBody?.appendChild(errEl);
                if (aiBody) aiBody.scrollTop = aiBody.scrollHeight;
                updateQuota(0);
                return;
            }
            if (!res.ok) throw new Error('Server error ' + res.status);
            const data = await res.json();
            if (data.sisa !== null && data.sisa !== undefined) updateQuota(data.sisa);

            if (aiBody) {
                aiBody.appendChild(buildAIBubble(data.jawaban, data.time));
                aiBody.scrollTop = aiBody.scrollHeight;
            }

            // Reset textarea
            ta.value = '';
            ta.style.height = 'auto';
            document.getElementById('char-count').textContent = '0';
        } catch (err) {
            // Tampilkan error di dalam panel, bukan popup browser. Pertanyaan tetap di kolom input.
            if (aiBody) {
                const errEl = document.createElement('p');
                errEl.className = 'text-sm text-red-800 bg-red-50 border border-red-200 rounded-xl px-3 py-2';
                errEl.setAttribute('role', 'alert');
                errEl.textContent = 'Asisten AI tidak bisa dihubungi. Pertanyaan Anda belum terkirim, coba kirim lagi.';
                aiBody.appendChild(errEl);
                aiBody.scrollTop = aiBody.scrollHeight;
            }
        } finally {
            setLoading(false);
            ta.focus();
        }
    }

    function updateQuota(sisa) {
        const el = document.getElementById('ai-quota');
        if (!el) return;
        el.textContent = sisa > 0 ? `Sisa ${sisa} pertanyaan hari ini.` : 'Kuota pertanyaan hari ini habis, terisi lagi besok.';
        el.classList.toggle('text-accent-700', sisa <= 3);
        el.classList.toggle('font-semibold', sisa <= 3);
        if (sisa <= 0) { ta.disabled = true; document.getElementById('ai-submit-btn').disabled = true; }
    }

    form.addEventListener('submit', submitAI);

    // Enter = kirim, Shift+Enter = newline
    ta.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    });

    // Simpan initial user dari server ke form dataset
    form.dataset.initial = '{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}';
})();

function fillPrompt(text) {
    const ta = document.getElementById('ai-textarea');
    if (!ta) return;
    ta.value = text;
    document.getElementById('char-count').textContent = text.length;
    openDrawer('drawer-chat-ai');
    ta.focus();
}

// ── AJAX Chat Real-time ─────────────────────────────────────────────────
(function () {
    const msgBody  = document.getElementById('msg-chat-body');
    const msgForm  = document.getElementById('msg-form');
    const msgInput = document.getElementById('msg-input');
    const msgBtn   = document.getElementById('msg-btn');
    const msgFile  = document.getElementById('msg-file');
    const fileBtn  = document.getElementById('msg-file-btn');
    const filePreview = document.getElementById('msg-file-preview');
    const fileName = document.getElementById('msg-file-name');
    const fileRemove = document.getElementById('msg-file-remove');
    const errorText = document.getElementById('msg-error');

    if (!msgBody || !msgForm) return;

    const fetchUrl = '{{ route("client.messages.fetch", $event) }}';
    const storeUrl = '{{ route("client.messages.store", $event) }}';
    const destroyUrlTemplate = '{{ route("client.messages.destroy", ["event" => $event, "message" => "__ID__"]) }}';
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

        const empty = msgBody.querySelector('.flex.flex-col.items-center');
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

    const firstUnread = document.getElementById('msg-first-unread');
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

{{-- Chart.js — dimuat hanya jika analytics siap --}}
@if($analyticsReady)
@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Gaya grafik bersama: font aplikasi, teks slate, grid samar, tooltip gelap (night)
    Chart.defaults.font.family = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#475569';
    Chart.defaults.elements.bar.borderRadius = 4;
    Chart.defaults.elements.bar.borderSkipped = 'start';
    Chart.defaults.datasets.bar.maxBarThickness = 40;
    Chart.defaults.plugins.tooltip.backgroundColor = '#0e1b3d';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;

    const tooltipDefaults = {
        backgroundColor: '#0e1b3d',
        titleColor: '#ffffff',
        bodyColor: '#e2e8f0',
        padding: 10,
        cornerRadius: 8,
        displayColors: true,
        callbacks: {
            label: function(ctx) {
                return ' ' + ctx.label + ': ' + ctx.raw + ' orang';
            }
        }
    };

    // ── 1. Bar Chart — Kategori Lomba ────────────────────────────────────
    @if($kategoriStats->isNotEmpty())
    const ctxKat = document.getElementById('chartKategoriLomba');
    if (ctxKat) {
        new Chart(ctxKat, {
            type: 'bar',
            data: {
                labels: @json($kategoriStats->pluck('nama')),
                datasets: [
                    {
                        label: 'Terdaftar',
                        data: @json($kategoriStats->pluck('terdaftar')),
                        backgroundColor: '#34528f',
                    },
                    {
                        label: 'Kuota',
                        data: @json($kategoriStats->pluck('kuota')),
                        backgroundColor: '#cbd5e1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 16, font: { size: 12 } } },
                    tooltip: { ...tooltipDefaults, callbacks: { label: ctx => ' ' + ctx.dataset.label + ': ' + ctx.raw } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' }, border: { display: false } },
                    x: { grid: { display: false }, ticks: {} }
                }
            }
        });
    }
    @endif

    // ── 2. Donut Chart — Distribusi Gender ───────────────────────────────
    @php
        $genderCollection = collect($stats['gender']);
        $genderLabels = $genderCollection->map(fn($v, $k) => $k === 'L' ? 'Laki-laki' : 'Perempuan')->values();
        $genderData   = $genderCollection->values();
    @endphp
    const ctxGender = document.getElementById('chartGender');
    if (ctxGender) {
        new Chart(ctxGender, {
            type: 'doughnut',
            data: {
                labels: @json($genderLabels),
                datasets: [{
                    data: @json($genderData),
                    // Kategorikal (urutan tetap): biru brand, teal — lolos validasi CVD
                    backgroundColor: ['#34528f', '#0d9488'],
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0e1b3d',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(ctx) {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? Math.round(ctx.raw / total * 100) : 0;
                                return ' ' + ctx.label + ': ' + ctx.raw + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // ── 3. Bar Chart — Sebaran Usia ──────────────────────────────────────
    @php
        $usiaCollection = collect($usiaGroups);
        $usiaLabels = $usiaCollection->keys();
        $usiaData   = $usiaCollection->values();
    @endphp
    const ctxUsia = document.getElementById('chartUsia');
    if (ctxUsia) {
        new Chart(ctxUsia, {
            type: 'bar',
            data: {
                labels: @json($usiaLabels),
                datasets: [{
                    label: 'Jumlah Peserta',
                    data: @json($usiaData),
                    backgroundColor: '#34528f',
                    hoverBackgroundColor: '#1f3a75',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0e1b3d',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: ctx => ' ' + ctx.raw + ' peserta'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#eef2f7' }, border: { display: false }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {}
                    }
                }
            }
        });
    }

    // ── 4. Bar Chart — Revenue per Kategori ─────────────────────────────
    @if($totalRevenue > 0)
    const ctxRevenue = document.getElementById('chartRevenue');
    if (ctxRevenue) {
        new Chart(ctxRevenue, {
            type: 'bar',
            data: {
                labels: @json($revenueStats->pluck('nama')),
                datasets: [{
                    label: 'Revenue (Rp)',
                    data: @json($revenueStats->pluck('revenue')),
                    backgroundColor: '#34528f',
                    hoverBackgroundColor: '#1f3a75',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0e1b3d',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(ctx) {
                                return ' Rp ' + ctx.raw.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                                                        callback: function(value) {
                                if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                                if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + 'rb';
                                return 'Rp ' + value;
                            }
                        },
                        grid: { color: '#eef2f7' }, border: { display: false }
                    },
                    x: {
                        grid: { display: false },
                        ticks: {}
                    }
                }
            }
        });
    }
    @endif
});
</script>
@endpush
@endif
@endsection
