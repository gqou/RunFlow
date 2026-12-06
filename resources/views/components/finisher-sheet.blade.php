{{-- Lembar hasil untuk event yang sudah Completed: medali + ringkasan per kategori. --}}
@props(['event'])
@php
    $kategori = $event->kategoriLomba->sortBy(fn ($k) => [$k->jarak_km === null ? 1 : 0, (float) $k->jarak_km, $k->urutan])->values()
        ->map(fn ($k) => [
            'nama' => $k->nama_kategori,
            'jarak' => $k->jarakLabel(),
            'jarak_km' => (float) $k->jarak_km,
            'peserta' => $event->peserta->where('id_kategori_lomba', $k->id)->count(),
        ]);
    $totalPeserta = $event->peserta->count();
    $totalKm = $kategori->sum(fn ($k) => $k['peserta'] * $k['jarak_km']);
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
@endphp
<section {{ $attributes->merge(['class' => 'rounded-2xl bg-night-900 text-white overflow-hidden']) }} aria-labelledby="h-finish">
    <div class="p-6 flex flex-col sm:flex-row gap-6 sm:items-center">
        {{-- Medali --}}
        <svg class="w-20 h-24 shrink-0" viewBox="0 0 80 96" aria-hidden="true">
            <path d="M22 0h14l10 34H32z" fill="#f2620f"/>
            <path d="M44 0h14L48 34H34z" fill="#34528f"/>
            <circle cx="40" cy="60" r="28" fill="#f5c451" stroke="#d99a1e" stroke-width="3"/>
            <circle cx="40" cy="60" r="20" fill="none" stroke="#d99a1e" stroke-width="1.5" stroke-dasharray="2 3"/>
            <text x="40" y="67" text-anchor="middle" font-family="Barlow Condensed, sans-serif" font-weight="700" font-size="20" fill="#7a4a06">FINISH</text>
        </svg>
        <div class="min-w-0">
            <p class="text-sm text-white/70">{{ $event->tanggal_event->locale('id')->translatedFormat('l, d F Y') }}{{ $event->lokasi ? ', ' . $event->lokasi : '' }}</p>
            <h2 id="h-finish" class="font-display text-3xl sm:text-4xl font-bold uppercase leading-none mt-1">{{ $event->nama_event }} sudah finish</h2>
            <p class="text-sm text-white/80 mt-2">Event sudah ditutup oleh EO. Ringkasan di bawah dihitung dari data peserta terakhir.</p>
        </div>
    </div>
    <dl class="grid grid-cols-2 {{ $event->review ? 'sm:grid-cols-4' : 'sm:grid-cols-3' }} border-t border-white/10 divide-x divide-white/10">
        <div class="px-6 py-4">
            <dt class="text-xs text-white/70">Peserta terdaftar</dt>
            <dd class="num text-3xl font-bold">{{ $fmt($totalPeserta) }}</dd>
        </div>
        <div class="px-6 py-4">
            <dt class="text-xs text-white/70">Kategori</dt>
            <dd class="num text-3xl font-bold">{{ $kategori->count() }}</dd>
        </div>
        <div class="px-6 py-4 border-t sm:border-t-0 border-white/10">
            <dt class="text-xs text-white/70">Total jarak lomba</dt>
            <dd class="num text-3xl font-bold">{{ $totalKm > 0 ? $fmt($totalKm) . ' km' : '—' }}</dd>
        </div>
        @if($event->review)
        <div class="px-6 py-4 border-t sm:border-t-0 border-white/10">
            <dt class="text-xs text-white/70">Rating untuk EO</dt>
            <dd class="num text-3xl font-bold">{{ $event->review->rating }}<span class="text-lg text-white/60"> / 5</span></dd>
        </div>
        @endif
    </dl>
    @if($kategori->isNotEmpty())
    <table class="w-full text-sm border-t border-white/10">
        <caption class="sr-only">Peserta per kategori</caption>
        <thead class="sr-only"><tr><th scope="col">Kategori</th><th scope="col">Jarak</th><th scope="col">Peserta</th></tr></thead>
        <tbody class="divide-y divide-white/10">
            @foreach($kategori as $k)
            <tr>
                <th scope="row" class="px-6 py-2.5 text-left font-semibold">{{ $k['nama'] }}</th>
                <td class="px-6 py-2.5 text-white/70 tabular-nums">{{ $k['jarak'] ?? '' }}</td>
                <td class="px-6 py-2.5 text-right num text-lg font-bold">{{ $fmt($k['peserta']) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
    <p class="px-6 py-3 text-xs text-white/60 border-t border-white/10">Total jarak lomba = jumlah peserta tiap kategori × jarak kategorinya.</p>
</section>
