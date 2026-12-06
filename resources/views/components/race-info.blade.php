{{-- Info lomba: lokasi, rute, race pack, dan kategori dengan jarak, jam start, cut-off. --}}
@props(['event'])
@php
    $kategori = $event->kategoriLomba->sortBy(fn ($k) => [$k->jarak_km === null ? 1 : 0, (float) $k->jarak_km, $k->urutan])->values();
    $maxJarak = max(1, (float) $kategori->max('jarak_km'));
    $tanggal = $event->tanggal_event->locale('id')->translatedFormat('l, d F Y');
@endphp
<section {{ $attributes->merge(['class' => 'card']) }} aria-labelledby="h-info-lomba">
    <div class="flex items-start justify-between gap-3 mb-4">
        <h2 id="h-info-lomba" class="font-bold text-slate-900">Info lomba</h2>
        {{ $actions ?? '' }}
    </div>

    <dl class="space-y-4 text-sm">
        <div class="flex gap-3">
            <dt class="sr-only">Race day</dt>
            <svg class="w-4 h-4 mt-0.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <dd>
                <span class="font-semibold text-slate-900">{{ $tanggal }}</span>
                @if($flagOff = $event->flagOffAt())
                    <span class="block text-slate-600">Flag-off pertama pukul {{ $flagOff->format('H.i') }}</span>
                @endif
            </dd>
        </div>
        <div class="flex gap-3">
            <dt class="sr-only">Lokasi start dan finish</dt>
            <svg class="w-4 h-4 mt-0.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <dd class="min-w-0">
                @if($event->lokasi)
                    <span class="font-semibold text-slate-900">{{ $event->lokasi }}</span>
                    <span class="block text-slate-600">Start dan finish</span>
                @else
                    <span class="text-slate-600">Lokasi start/finish belum diisi</span>
                @endif
                @if($event->link_rute)
                    <a href="{{ $event->link_rute }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-1 mt-1 font-semibold text-primary-700 underline decoration-primary-300 hover:decoration-current underline-offset-2">
                        Lihat peta rute
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span class="sr-only">(membuka tab baru)</span>
                    </a>
                @endif
            </dd>
        </div>
        <div class="flex gap-3">
            <dt class="sr-only">Pengambilan race pack</dt>
            <svg class="w-4 h-4 mt-0.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            <dd class="min-w-0">
                @if($event->lokasi_rpc || $event->rpc_mulai)
                    <span class="font-semibold text-slate-900">Race pack: {{ $event->jadwalRpcLabel() ?? 'tanggal belum diisi' }}</span>
                    <span class="block text-slate-600">{{ $event->lokasi_rpc ?: 'Lokasi belum diisi' }}</span>
                @else
                    <span class="text-slate-600">Jadwal pengambilan race pack belum diisi</span>
                @endif
            </dd>
        </div>
    </dl>

    @if($kategori->isNotEmpty())
    <div class="mt-5 pt-5 border-t border-slate-100">
        <h3 class="text-sm font-semibold text-slate-900 mb-3">Kategori dan jarak</h3>
        <ul class="space-y-3">
            @foreach($kategori as $kat)
            <li>
                <div class="flex items-baseline justify-between gap-3">
                    <span class="font-semibold text-slate-900 text-sm">{{ $kat->nama_kategori }}</span>
                    <span class="num text-lg font-bold text-slate-900 tabular-nums">{{ $kat->jarakLabel() ?? '—' }}</span>
                </div>
                <div class="h-1.5 mt-1 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">
                    @if($kat->jarak_km)
                        <div class="h-full rounded-full bg-primary-500" style="width: {{ max(6, round($kat->jarak_km / $maxJarak * 100)) }}%"></div>
                    @endif
                </div>
                <p class="text-xs text-slate-600 mt-1">
                    @if($kat->jamStartLabel())Start {{ $kat->jamStartLabel() }}@else Jam start belum diisi @endif{{ $kat->cutOffLabel() ? ', cut-off ' . $kat->cutOffLabel() : '' }}
                </p>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    <dl class="mt-5 pt-5 border-t border-slate-100 grid grid-cols-2 gap-3 text-sm">
        <div>
            <dt class="text-slate-600">Jenis event</dt>
            <dd class="font-semibold text-slate-900">{{ $event->kategori_event }}</dd>
        </div>
        <div>
            <dt class="text-slate-600">Target peserta</dt>
            <dd class="font-semibold text-slate-900 tabular-nums">{{ number_format($event->target_peserta, 0, ',', '.') }} orang</dd>
        </div>
    </dl>

    {{ $slot }}
</section>
