@extends('layouts.app')
@section('title', 'Data Peserta')
@section('nav_peserta', 'active')

@section('content')
<div class="space-y-6">
    <x-page-header title="Data peserta">
        Jumlah peserta tiap event dibanding target. Pilih event untuk melihat atau mengunggah peserta.
    </x-page-header>

    @if($events->isEmpty())
        <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-14 px-6">
            <p class="text-slate-900 font-bold mb-1">Belum ada event</p>
            <p class="text-slate-600 text-sm">Event yang sudah disetujui akan muncul di sini.</p>
        </div>
    @else
        <ul class="space-y-3">
            @foreach($events as $event)
            @php
                $jumlah = $event->peserta->count();
                $pct = $event->target_peserta > 0 ? min(100, round($jumlah / $event->target_peserta * 100)) : 0;
            @endphp
            <li class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div class="min-w-0">
                        <h2 class="font-bold text-slate-900">
                            <a href="{{ route('eo.events.show', $event) }}" class="hover:text-primary-700">{{ $event->nama_event }}</a>
                        </h2>
                        <p class="text-sm text-slate-600 mt-1">
                            {{ $event->kategori_event }}, {{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-5 shrink-0 flex-wrap">
                        <p class="md:text-right">
                            <span class="num text-3xl font-bold text-slate-900">{{ number_format($jumlah, 0, ',', '.') }}</span>
                            <span class="num text-base font-semibold text-slate-500">/ {{ number_format($event->target_peserta, 0, ',', '.') }}</span>
                            <span class="block text-xs text-slate-600">peserta ({{ $pct }}% target)</span>
                        </p>
                        <div class="flex gap-2">
                            <a href="{{ route('eo.events.peserta', $event) }}" class="btn-secondary">Lihat peserta</a>
                            @if($event->kategoriLomba->isNotEmpty())
                                <a href="{{ route('eo.events.upload-csv', $event) }}" class="btn-primary">Unggah CSV</a>
                            @endif
                        </div>
                    </div>
                </div>

                @if($event->kategoriLomba->isNotEmpty())
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-3">
                    @foreach($event->kategoriLomba as $kat)
                    @php
                        $terdaftar = $event->peserta->where('id_kategori_lomba', $kat->id)->count();
                        $katPct = $kat->kuota > 0 ? min(100, round($terdaftar / $kat->kuota * 100)) : 0;
                        $penuh = $terdaftar >= $kat->kuota;
                    @endphp
                    <div>
                        <div class="flex items-baseline justify-between text-sm mb-1">
                            <span class="font-semibold text-slate-800">{{ $kat->nama_kategori }}</span>
                            <span class="tabular-nums {{ $penuh ? 'text-accent-700 font-semibold' : 'text-slate-600' }}">{{ $terdaftar }} / {{ $kat->kuota }}{{ $penuh ? ', penuh' : '' }}</span>
                        </div>
                        <div class="h-1.5 bg-slate-200 rounded-full overflow-hidden" role="img" aria-label="{{ $katPct }}% kuota terisi">
                            <div class="h-full rounded-full {{ $penuh ? 'bg-accent-500' : 'bg-primary-600' }}" style="width: {{ $katPct }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">Client belum menentukan kategori lomba, jadi CSV peserta belum bisa diunggah.</p>
                @endif
            </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
