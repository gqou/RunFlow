@extends('layouts.app')
@section('title', 'Dashboard')
@section('nav_dashboard', 'active')

@section('content')
<div class="space-y-6">

    <x-page-header title="Dashboard">
        Event dari seluruh Client yang ditangani {{ auth()->user()->name }}
    </x-page-header>

    {{-- Ringkasan status — sekaligus filter --}}
    @php
        $statCards = [
            ['label' => 'Semua event',       'key' => null,          'value' => $stats['total_events']],
            ['label' => 'Perlu ditinjau',    'key' => 'Pending',     'value' => $stats['pending'], 'attention' => $stats['pending'] > 0],
            ['label' => 'Sedang disiapkan',  'key' => 'In Progress', 'value' => $stats['in_progress']],
            ['label' => 'Selesai',           'key' => 'Completed',   'value' => $stats['done']],
        ];
    @endphp
    <nav aria-label="Filter status event"
         class="grid grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-2xl overflow-hidden divide-x divide-y lg:divide-y-0 divide-slate-200">
        @foreach($statCards as $card)
        @php $active = $card['key'] ? request('status') === $card['key'] : !request('status'); @endphp
        <a href="{{ route('eo.dashboard', array_filter(['status' => $card['key'], 'search' => request('search')])) }}"
           @if($active) aria-current="page" @endif
           class="relative px-5 py-4 transition-colors {{ $active ? 'bg-slate-50' : 'hover:bg-slate-50' }}">
            @if($active)
                <span class="absolute inset-x-0 bottom-0 h-[3px] bg-slate-900" aria-hidden="true"></span>
            @endif
            <span class="block text-sm {{ $active ? 'text-slate-900 font-semibold' : 'text-slate-600' }}">{{ $card['label'] }}</span>
            <span class="num block text-4xl font-bold mt-1 {{ !empty($card['attention']) ? 'text-accent-600' : 'text-slate-900' }}">{{ $card['value'] }}</span>
        </a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Daftar event --}}
        <section class="lg:col-span-2 space-y-3 min-w-0" aria-labelledby="judul-daftar">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 id="judul-daftar" class="text-lg font-bold text-slate-900">
                        {{ collect($statCards)->firstWhere('key', request('status'))['label'] ?? 'Semua event' }}
                    </h2>
                    @if(request('search') || request('status'))
                        <p class="text-sm text-slate-500">{{ $events->total() }} event ditemukan</p>
                    @endif
                </div>
                <form method="GET" action="{{ route('eo.dashboard') }}" class="w-full sm:w-72" role="search">
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <label for="cari-event" class="sr-only">Cari event atau Client</label>
                    <div class="relative">
                        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input id="cari-event" type="search" name="search" value="{{ request('search') }}"
                            class="form-input pl-9" placeholder="Cari event atau Client">
                    </div>
                </form>
            </div>

            @if(request('search'))
            <div class="flex items-center gap-2 text-sm">
                <span class="text-slate-500">Hasil untuk</span>
                <span class="font-semibold text-slate-800">"{{ request('search') }}"</span>
                <a href="{{ route('eo.dashboard', array_filter(['status' => request('status')])) }}" class="text-primary-700 font-semibold underline decoration-primary-300 hover:decoration-current underline-offset-2">Hapus pencarian</a>
            </div>
            @endif

            @forelse($events as $event)
            @php
                $progressTotal = $event->progress->count();
                $progressDone  = $event->progress->where('status_tahapan', 'Done')->count();
                $pesertaPercent = $event->target_peserta > 0
                    ? min(100, round($event->peserta_count / $event->target_peserta * 100))
                    : 0;
                $daysUntil = (int) now()->startOfDay()->diffInDays($event->tanggal_event, false);
                $isActive = !in_array($event->status_event, ['Completed', 'Rejected']);
                $clientName = $event->client?->clientProfile?->nama_instansi ?? $event->client?->name ?? 'Client';
            @endphp
            <a href="{{ route('eo.events.show', $event) }}"
               class="group block bg-white border rounded-2xl p-5 transition hover:shadow-xs {{ $event->status_event === 'Pending' ? 'border-accent-200 hover:border-accent-400' : 'border-slate-200 hover:border-primary-300' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="num text-sm font-bold text-slate-700 px-1 border border-slate-400 rounded-sm leading-tight shrink-0" title="Nomor event">{{ $event->nomorBib() }}</span>
                            <h3 class="font-bold text-slate-900 group-hover:text-primary-700 transition-colors truncate">{{ $event->nama_event }}</h3>
                        </div>
                        <p class="text-sm text-slate-600 mt-1">
                            <span class="font-medium text-slate-800">{{ $clientName }}</span>,
                            {{ $event->kategori_event }}, {{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if($daysUntil >= 0 && $isActive)
                            <span class="num text-lg font-bold leading-none text-accent-600" title="{{ $daysUntil }} hari lagi">D-{{ $daysUntil }}</span>
                        @endif
                        @include('components.status-badge', ['status' => $event->status_event])
                    </div>
                </div>

                @if($event->status_event === 'Pending')
                    <p class="mt-3 text-sm text-accent-700">Pengajuan baru. Buka untuk menyetujui atau menolak.</p>
                @elseif($event->status_event === 'In Progress' && $event->peserta_count === 0)
                    <p class="mt-3 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">Data peserta belum diunggah.</p>
                @endif

                @if($event->status_event !== 'Pending' && $event->status_event !== 'Rejected')
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-baseline justify-between mb-1.5">
                            <span class="text-xs font-semibold text-slate-600">Tahapan</span>
                            <span class="text-xs text-slate-600 tabular-nums">{{ $progressTotal > 0 ? $progressDone . ' dari ' . $progressTotal . ' selesai' : 'Belum ada tahapan' }}</span>
                        </div>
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
                            <span class="text-xs text-slate-600 tabular-nums">{{ number_format($event->peserta_count, 0, ',', '.') }} / {{ number_format($event->target_peserta, 0, ',', '.') }} ({{ $pesertaPercent }}%)</span>
                        </div>
                        <div class="h-2 bg-slate-200 rounded-full overflow-hidden" role="img" aria-label="{{ $pesertaPercent }}% dari target peserta">
                            <div class="h-full rounded-full bg-primary-400" style="width: {{ $pesertaPercent }}%"></div>
                        </div>
                    </div>
                </div>
                @endif
            </a>
            @empty
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-14 px-6">
                @if(request('search') || request('status'))
                    <p class="text-slate-900 font-bold mb-1">Tidak ada event yang cocok</p>
                    <p class="text-slate-600 text-sm mb-5">Ubah filter status atau kata kunci pencarian.</p>
                    <a href="{{ route('eo.dashboard') }}" class="btn-secondary">Tampilkan semua event</a>
                @else
                    <p class="text-slate-900 font-bold mb-1">Belum ada event</p>
                    <p class="text-slate-600 text-sm max-w-xs mx-auto">Pengajuan event dari Client akan muncul di sini.</p>
                @endif
            </div>
            @endforelse

            @if($events->hasPages())
            <div class="flex items-center justify-between flex-wrap gap-2 pt-2">
                <p class="text-sm text-slate-500">{{ $events->firstItem() }}–{{ $events->lastItem() }} dari {{ $events->total() }}</p>
                <div>{{ $events->links() }}</div>
            </div>
            @endif
        </section>

        {{-- Race day terdekat --}}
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
                <a href="{{ route('eo.events.show', $upcomingEvent) }}" class="mt-5 btn-secondary w-full">Kelola event</a>
            </div>
            @else
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-5">
                <h2 class="text-sm font-semibold text-slate-600">Race day terdekat</h2>
                <p class="text-sm text-slate-600 mt-2">Belum ada event aktif yang dijadwalkan.</p>
            </div>
            @endif

            {{-- Penilaian dari Client --}}
            <section class="bg-white border border-slate-200 rounded-2xl p-5" aria-labelledby="judul-rating">
                <h2 id="judul-rating" class="text-sm font-semibold text-slate-600">Penilaian dari Client</h2>
                @if($rating['jumlah'] > 0)
                    <p class="mt-2">
                        <span class="num text-5xl font-bold text-slate-900 leading-none">{{ number_format($rating['rata'], 1, ',', '.') }}</span>
                        <span class="num text-lg font-semibold text-slate-500">/ 5</span>
                        <span class="block text-sm text-slate-600 mt-1">rata-rata dari {{ $rating['jumlah'] }} event selesai</span>
                    </p>
                    <dl class="mt-4 space-y-1.5" aria-label="Sebaran nilai">
                        @for($n = 5; $n >= 1; $n--)
                            @php $jml = (int) ($rating['sebaran'][$n] ?? 0); $pct = round($jml / $rating['jumlah'] * 100); @endphp
                            <div class="flex items-center gap-2 text-xs">
                                <dt class="num w-3 text-sm font-bold text-slate-700">{{ $n }}</dt>
                                <dd class="flex-1 h-2 bg-slate-100 rounded-full overflow-hidden"><div class="h-full bg-primary-600 rounded-full" style="width: {{ $pct }}%"></div></dd>
                                <dd class="w-6 text-right tabular-nums text-slate-600">{{ $jml }}</dd>
                            </div>
                        @endfor
                    </dl>
                    <div class="mt-4 space-y-3">
                        @foreach($rating['terbaru'] as $review)
                            <figure class="pt-3 border-t border-slate-100">
                                <figcaption class="text-xs text-slate-600">
                                    <span class="num text-base font-bold text-slate-900">{{ $review->rating }}</span>/5 dari
                                    {{ $review->client?->clientProfile?->nama_instansi ?? $review->client?->name ?? 'Client' }},
                                    <a href="{{ route('eo.events.show', $review->id_event) }}" class="font-semibold text-slate-800 hover:underline">{{ $review->event?->nama_event }}</a>
                                </figcaption>
                                @if($review->komentar)
                                    <blockquote class="text-sm text-slate-700 mt-1 line-clamp-3">{{ $review->komentar }}</blockquote>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-600 mt-2">Belum ada penilaian. Client bisa memberi nilai setelah event ditandai selesai.</p>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
