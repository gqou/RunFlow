@props([
    'compact' => false,
    'maxEvents' => 1,
])

{{-- Ilustrasi statis dashboard client untuk landing page. Data di bawah adalah contoh. --}}
@php
    $events = [
        ['nama' => 'Jakarta Corporate Run 2026', 'kategori' => 'Corporate Run', 'tanggal' => '15 Mar 2026', 'days_until' => 72,
         'status' => 'In Progress', 'progress_done' => 5, 'progress_total' => 8, 'peserta_count' => 1240, 'target_peserta' => 2000, 'peserta_percent' => 62],
        ['nama' => 'Bandung Fun Run 2026', 'kategori' => 'Fun Run', 'tanggal' => '22 Apr 2026', 'days_until' => 110,
         'status' => 'Pending', 'progress_done' => 1, 'progress_total' => 10, 'peserta_count' => 85, 'target_peserta' => 1500, 'peserta_percent' => 6],
        ['nama' => 'Surabaya Night Run', 'kategori' => 'Night Run', 'tanggal' => '10 Jan 2026', 'days_until' => null,
         'status' => 'Completed', 'progress_done' => 8, 'progress_total' => 8, 'peserta_count' => 980, 'target_peserta' => 1000, 'peserta_percent' => 98],
    ];
    $visibleEvents = array_slice($events, 0, $maxEvents);
@endphp

<div {{ $attributes->merge(['class' => 'bg-slate-50 space-y-3', 'aria-hidden' => 'true']) }}>
    <div>
        <p class="font-display font-bold text-slate-900 leading-none {{ $compact ? 'text-lg' : 'text-2xl' }}">Halo, Budi Santoso</p>
        <p class="text-slate-500 mt-1 {{ $compact ? 'text-xs' : 'text-xs' }}">PT BUMN Energi</p>
    </div>

    <div class="grid grid-cols-3 bg-white border border-slate-200 rounded-xl divide-x divide-slate-200">
        @foreach([['Disiapkan EO', '2', 'text-slate-900'], ['Menunggu', '1', 'text-accent-600'], ['Peserta', '1.325', 'text-slate-900']] as [$label, $value, $color])
            <div class="{{ $compact ? 'px-2.5 py-2' : 'px-4 py-3' }}">
                <p class="text-slate-600 {{ $compact ? 'text-xs' : 'text-xs' }}">{{ $label }}</p>
                <p class="num font-bold leading-none mt-1 {{ $color }} {{ $compact ? 'text-xl' : 'text-3xl' }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="flex items-center gap-1.5 flex-wrap">
        @foreach([['Semua', 4, true], ['Pending', 1, false], ['Berjalan', 2, false], ['Selesai', 1, false]] as [$label, $count, $active])
            <span class="inline-flex items-center gap-1 rounded-lg font-semibold {{ $compact ? 'px-2 py-1 text-xs' : 'px-3 py-1.5 text-xs' }} {{ $active ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600' }}">
                {{ $label }}
                <span class="tabular-nums {{ $active ? 'text-white/70' : 'text-slate-500' }}">{{ $count }}</span>
            </span>
        @endforeach
    </div>

    <div class="space-y-2">
        @foreach($visibleEvents as $event)
            @include('components.mockups.partials.client-event-card', ['event' => $event, 'compact' => $compact])
        @endforeach
    </div>
</div>
