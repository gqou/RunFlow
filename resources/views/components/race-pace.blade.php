{{-- Pace pendaftaran: peserta per minggu dan proyeksi terhadap target saat race day. $pace dari App\Support\RacePace::hitung(). --}}
@props(['pace'])
@php
    $st = $pace['status'];
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
    $skala = max(1, $pace['target'], $pace['proyeksi']);
    $wTerdaftar = min(100, $pace['terdaftar'] / $skala * 100);
    $wProyeksi = min(100, $pace['proyeksi'] / $skala * 100);
    $wTarget = min(100, $pace['target'] / $skala * 100);
    $mingguTersisa = max(1, $pace['hari_tersisa'] / 7);
    $butuhPerMinggu = (int) ceil(max(0, $pace['target'] - $pace['terdaftar']) / $mingguTersisa);
    $border = match ($st) { 'aman', 'tercapai' => 'border-l-teal-600', 'tertinggal' => 'border-l-accent-500', default => 'border-l-slate-300' };
@endphp
@if($st !== 'tidak-berlaku')
<section {{ $attributes->merge(['class' => "card border-l-4 $border"]) }} aria-labelledby="h-pace">
    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h2 id="h-pace" class="text-lg font-bold text-slate-900">Pace pendaftaran</h2>
        @if(in_array($st, ['aman', 'tertinggal'], true))
            <p class="text-sm text-slate-600">
                <span class="num text-2xl font-bold text-slate-900">{{ number_format($pace['per_minggu'], 1, ',', '.') }}</span>
                peserta/minggu
            </p>
        @endif
    </div>

    <p class="text-sm text-slate-700 mt-2">
        @switch($st)
            @case('tercapai')
                Target {{ $fmt($pace['target']) }} peserta sudah tercapai, {{ $pace['hari_tersisa'] }} hari sebelum race day.
                @break
            @case('aman')
                Dengan pace ini, target {{ $fmt($pace['target']) }} peserta tercapai sekitar
                <span class="font-semibold text-slate-900">{{ $pace['tercapai_pada']->locale('id')->translatedFormat('d F Y') }}</span>,
                {{ $pace['hari_sebelum_race'] }} hari sebelum race day.
                @break
            @case('tertinggal')
                Dengan pace ini, peserta saat race day diperkirakan <span class="font-semibold text-slate-900">{{ $fmt($pace['proyeksi']) }}</span>,
                <span class="font-semibold text-accent-700">kurang {{ $fmt($pace['selisih']) }}</span> dari target.
                Butuh sekitar {{ $fmt($butuhPerMinggu) }} peserta/minggu untuk mengejar.
                @break
            @default
                Belum ada data pendaftar. Pace muncul setelah data peserta diunggah.
        @endswitch
    </p>

    @if(in_array($st, ['aman', 'tertinggal'], true))
    <div class="mt-5">
        <div class="relative h-3 rounded-full bg-slate-100" role="img"
             aria-label="Terdaftar {{ $fmt($pace['terdaftar']) }}, proyeksi {{ $fmt($pace['proyeksi']) }}, target {{ $fmt($pace['target']) }}">
            <div class="absolute inset-y-0 left-0 rounded-full"
                 style="width: {{ $wProyeksi }}%; background: repeating-linear-gradient(135deg, #bcc7de 0 4px, #dde3ef 4px 8px);"></div>
            <div class="absolute inset-y-0 left-0 rounded-full bg-primary-600 ring-2 ring-white" style="width: {{ max(1.5, $wTerdaftar) }}%"></div>
            <div class="absolute -top-1.5 -bottom-1.5 w-0.5 bg-slate-900" style="left: calc({{ $wTarget }}% - 1px)"></div>
        </div>
        <ul class="flex flex-wrap gap-x-5 gap-y-1 mt-3 text-xs text-slate-600">
            <li class="flex items-center gap-1.5"><span class="w-3 h-2 rounded-xs bg-primary-600" aria-hidden="true"></span>Terdaftar {{ $fmt($pace['terdaftar']) }}</li>
            <li class="flex items-center gap-1.5"><span class="w-3 h-2 rounded-xs" style="background: repeating-linear-gradient(135deg, #bcc7de 0 2px, #dde3ef 2px 4px);" aria-hidden="true"></span>Proyeksi race day {{ $fmt($pace['proyeksi']) }}</li>
            <li class="flex items-center gap-1.5"><span class="w-0.5 h-3 bg-slate-900" aria-hidden="true"></span>Target {{ $fmt($pace['target']) }}</li>
        </ul>
        <p class="text-xs text-slate-500 mt-2">Dihitung dari waktu daftar {{ \App\Support\RacePace::JENDELA_HARI }} hari terakhir, {{ $pace['hari_tersisa'] }} hari menuju race day.</p>
    </div>
    @endif
</section>
@endif
