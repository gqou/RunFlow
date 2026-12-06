@extends('layouts.app')
@section('title', 'Dashboard')
@section('nav_dashboard', 'active')

@section('content')
<div class="space-y-6">

    {{-- Header: sapaan + ringkasan angka yang bisa ditindaklanjuti --}}
    <section class="space-y-5">
        <div>
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight leading-none">
                Halo, {{ auth()->user()->name }}
            </h1>
            <p class="text-slate-500 text-sm mt-2">
                {{ auth()->user()->clientProfile?->nama_instansi ?? 'Kelola semua event lari Anda dari satu tempat' }}
            </p>
        </div>

        @php
            $pesertaPct = $stats['target'] > 0 ? min(100, round($stats['peserta'] / $stats['target'] * 100)) : 0;
        @endphp
        <dl class="grid grid-cols-1 sm:grid-cols-3 bg-white border border-slate-200 rounded-2xl divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
            <div class="px-5 py-4">
                <dt class="text-sm text-slate-600">Sedang disiapkan EO</dt>
                <dd class="num text-4xl font-bold text-slate-900 mt-1">{{ $stats['in_progress'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-sm text-slate-600">Menunggu persetujuan EO</dt>
                <dd class="num text-4xl font-bold mt-1 {{ $stats['pending'] > 0 ? 'text-accent-600' : 'text-slate-900' }}">{{ $stats['pending'] }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-sm text-slate-600">Peserta terdaftar (event aktif)</dt>
                <dd class="mt-1 flex items-baseline gap-1.5">
                    <span class="num text-4xl font-bold text-slate-900">{{ number_format($stats['peserta'], 0, ',', '.') }}</span>
                    <span class="num text-xl font-semibold text-slate-500">/ {{ number_format($stats['target'], 0, ',', '.') }}</span>
                </dd>
                <div class="mt-2 h-1.5 bg-slate-100 rounded-full overflow-hidden" role="presentation">
                    <div class="h-full bg-primary-600 rounded-full" style="width: {{ $pesertaPct }}%"></div>
                </div>
            </div>
        </dl>
    </section>

    {{-- Filter status + pencarian --}}
    <div class="flex items-center gap-2 flex-wrap">
        @php
            $tabs = [
                ['label' => 'Semua',    'key' => null,         'count' => $stats['total'],       'active' => !request('status')],
                ['label' => 'Pending',  'key' => 'Pending',    'count' => $stats['pending'],     'active' => request('status') === 'Pending'],
                ['label' => 'Berjalan', 'key' => 'In Progress','count' => $stats['in_progress'], 'active' => request('status') === 'In Progress'],
                ['label' => 'Selesai',  'key' => 'Completed',  'count' => $stats['done'],        'active' => request('status') === 'Completed'],
            ];
        @endphp
        <nav class="flex items-center gap-2 flex-wrap" aria-label="Filter status event">
            @foreach($tabs as $tab)
            <a href="{{ $tab['key'] ? route('client.dashboard', array_filter(['status' => $tab['key'], 'q' => request('q')])) : route('client.dashboard', array_filter(['q' => request('q')])) }}"
               @if($tab['active']) aria-current="page" @endif
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ $tab['active'] ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300 hover:text-slate-900' }}">
                {{ $tab['label'] }}
                <span class="tabular-nums text-xs {{ $tab['active'] ? 'text-white/70' : 'text-slate-500' }}">{{ $tab['count'] }}</span>
            </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('client.dashboard') }}" class="w-full sm:w-auto sm:ml-auto" role="search">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <label for="cari-event" class="sr-only">Cari event</label>
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="cari-event" type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama event"
                    class="form-input pl-9 py-2 text-sm w-full sm:w-56">
            </div>
        </form>
    </div>

    @if(request('q'))
    <div class="flex items-center gap-2 text-sm">
        <span class="text-slate-500">Hasil untuk</span>
        <span class="font-semibold text-slate-800">"{{ request('q') }}"</span>
        <a href="{{ route('client.dashboard', array_filter(['status' => request('status')])) }}" class="text-primary-700 font-semibold underline decoration-primary-300 hover:decoration-current underline-offset-2">Hapus pencarian</a>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Daftar event --}}
        <section class="lg:col-span-2 space-y-3 min-w-0" aria-labelledby="judul-event-saya">
            <div class="flex items-baseline justify-between">
                <h2 id="judul-event-saya" class="text-lg font-bold text-slate-900">Event saya</h2>
                @if(request('status') || request('q'))
                    <p class="text-sm text-slate-500">{{ $events->total() }} event ditemukan</p>
                @endif
            </div>

            @if($events->isEmpty())
                <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-14 px-6">
                    @if(request('status') || request('q'))
                        <p class="text-slate-900 font-bold mb-1">Tidak ada event yang cocok</p>
                        <p class="text-slate-600 text-sm mb-5">Ubah filter status atau kata kunci pencarian.</p>
                        <a href="{{ route('client.dashboard') }}" class="btn-secondary">Tampilkan semua event</a>
                    @else
                        <p class="text-slate-900 font-bold mb-1">Belum ada event</p>
                        <p class="text-slate-600 text-sm mb-5 max-w-xs mx-auto">Ajukan event lari pertama Anda. EO akan meninjau dan menyiapkan tahapannya.</p>
                        <a href="{{ route('client.events.create') }}" class="btn-primary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Ajukan event
                        </a>
                    @endif
                </div>
            @else
                @foreach($events as $event)
                @php
                    $progressTotal = $event->progress->count();
                    $progressDone  = $event->progress->where('status_tahapan', 'Done')->count();
                    $progressPercent = $progressTotal > 0 ? round($progressDone / $progressTotal * 100) : 0;
                    $pesertaPercent  = $event->target_peserta > 0
                        ? min(100, round($event->peserta_count / $event->target_peserta * 100))
                        : 0;
                    $daysUntil = (int) now()->startOfDay()->diffInDays($event->tanggal_event, false);
                    $isActive = !in_array($event->status_event, ['Completed', 'Rejected']);
                @endphp
                <a href="{{ route('client.events.show', $event) }}"
                   class="group block bg-white border border-slate-200 rounded-2xl p-5 hover:border-primary-300 hover:shadow-xs transition">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="num text-sm font-bold text-slate-700 px-1 border border-slate-400 rounded-sm leading-tight shrink-0" title="Nomor event">{{ $event->nomorBib() }}</span>
                                <h3 class="font-bold text-slate-900 group-hover:text-primary-700 transition-colors truncate">{{ $event->nama_event }}</h3>
                            </div>
                            <p class="text-sm text-slate-600 mt-1">
                                {{ $event->kategori_event }}, {{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }}{{ $event->lokasi ? ', ' . $event->lokasi : '' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($daysUntil >= 0 && $isActive)
                                <span class="num text-lg font-bold leading-none text-accent-600" title="{{ $daysUntil }} hari lagi">D-{{ $daysUntil }}</span>
                            @endif
                            @include('components.status-badge', ['status' => $event->status_event])
                        </div>
                    </div>

                    @if($event->status_event === 'In Progress' && $event->peserta_count === 0)
                        <p class="mt-3 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">Data peserta belum diunggah EO.</p>
                    @endif

                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div class="flex items-baseline justify-between mb-1.5">
                                <span class="text-xs font-semibold text-slate-600">Tahapan</span>
                                <span class="text-xs text-slate-600 tabular-nums">
                                    {{ $progressTotal > 0 ? $progressDone . ' dari ' . $progressTotal . ' selesai' : 'Belum ada tahapan' }}
                                </span>
                            </div>
                            {{-- Setiap segmen = satu tahapan, seperti lintasan --}}
                            <div class="flex gap-0.5" role="img" aria-label="{{ $progressDone }} dari {{ $progressTotal }} tahapan selesai">
                                @if($progressTotal > 0)
                                    @for($i = 0; $i < $progressTotal; $i++)
                                        <div class="h-2 flex-1 first:rounded-l-full last:rounded-r-full {{ $i < $progressDone ? 'bg-primary-600' : 'bg-slate-200' }}"></div>
                                    @endfor
                                @else
                                    <div class="h-2 flex-1 rounded-full bg-slate-200"></div>
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="flex items-baseline justify-between mb-1.5">
                                <span class="text-xs font-semibold text-slate-600">Peserta</span>
                                <span class="text-xs text-slate-600 tabular-nums">
                                    {{ number_format($event->peserta_count, 0, ',', '.') }} / {{ number_format($event->target_peserta, 0, ',', '.') }} ({{ $pesertaPercent }}%)
                                </span>
                            </div>
                            <div class="h-2 bg-slate-200 rounded-full overflow-hidden" role="img" aria-label="{{ $pesertaPercent }}% dari target peserta">
                                <div class="h-full rounded-full bg-primary-400" style="width: {{ $pesertaPercent }}%"></div>
                            </div>
                        </div>
                    </div>
                </a>
                @endforeach

                @if($events->hasPages())
                <div class="flex items-center justify-between flex-wrap gap-2 pt-2">
                    <p class="text-sm text-slate-500">
                        {{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ $events->total() }}
                    </p>
                    <div>{{ $events->links() }}</div>
                </div>
                @endif
            @endif
        </section>

        {{-- Race day terdekat: nomor bib --}}
        <aside class="space-y-4 min-w-0">
            @if($upcomingEvent)
            @php
                $sidebarDays = (int) now()->startOfDay()->diffInDays($upcomingEvent->tanggal_event, false);
                $sidebarTotal = $upcomingEvent->progress->count();
                $sidebarDone = $upcomingEvent->progress->where('status_tahapan', 'Done')->count();
            @endphp
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="text-sm font-semibold text-slate-600">Race day terdekat</h2>

                <div class="mt-4 flex items-center gap-4">
                    <div class="bib shrink-0 min-w-[6.5rem]">
                        <span class="num text-5xl font-bold leading-none">{{ max(0, $sidebarDays) }}</span>
                        <span class="text-xs font-semibold text-slate-600 mt-1">hari lagi</span>
                    </div>
                    <div class="min-w-0">
                        <p class="font-bold text-slate-900 leading-snug">{{ $upcomingEvent->nama_event }}</p>
                        <p class="text-sm text-slate-600 mt-0.5">{{ $upcomingEvent->tanggal_event->locale('id')->translatedFormat('d F Y') }}</p>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="flex items-baseline justify-between mb-1.5">
                        <span class="text-xs font-semibold text-slate-600">Tahapan</span>
                        <span class="text-xs text-slate-600 tabular-nums">{{ $sidebarDone }} dari {{ $sidebarTotal }} selesai</span>
                    </div>
                    <div class="flex gap-0.5" role="img" aria-label="{{ $sidebarDone }} dari {{ $sidebarTotal }} tahapan selesai">
                        @if($sidebarTotal > 0)
                            @for($i = 0; $i < $sidebarTotal; $i++)
                                <div class="h-2 flex-1 first:rounded-l-full last:rounded-r-full {{ $i < $sidebarDone ? 'bg-primary-600' : 'bg-slate-200' }}"></div>
                            @endfor
                        @else
                            <div class="h-2 flex-1 rounded-full bg-slate-200"></div>
                        @endif
                    </div>
                </div>

                <a href="{{ route('client.events.show', $upcomingEvent) }}"
                   class="mt-5 btn-secondary w-full">
                    Buka event
                </a>
            </div>
            @else
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-5">
                <h2 class="text-sm font-semibold text-slate-600">Race day terdekat</h2>
                <p class="text-sm text-slate-600 mt-2">Belum ada event aktif yang dijadwalkan.</p>
            </div>
            @endif
        </aside>
    </div>
</div>
@endsection
