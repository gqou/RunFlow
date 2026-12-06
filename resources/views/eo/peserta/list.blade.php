@extends('layouts.app')
@section('title', 'Daftar Peserta — ' . $event->nama_event)
@section('nav_peserta', 'active')

@section('content')
<div class="space-y-6">
    <x-page-header title="Daftar peserta" :back="route('eo.events.show', $event)" back-label="Kembali ke event">
        {{ $event->nama_event }}
        <x-slot:actions>
            @if($peserta->total() > 0 || request()->hasAny(['q', 'kategori']))
                <a href="{{ route('eo.events.peserta.export', array_filter(['event' => $event->id, 'kategori' => request('kategori')])) }}" class="btn-secondary">Ekspor CSV</a>
            @endif
            @if($event->kategoriLomba->isNotEmpty())
                <a href="{{ route('eo.events.peserta.create', $event) }}" class="btn-secondary">Tambah peserta</a>
                <a href="{{ route('eo.events.upload-csv', $event) }}" class="btn-primary">Unggah CSV</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="flex flex-col lg:flex-row lg:items-center gap-3 lg:justify-between">
        {{-- Filter kategori --}}
        @if($event->kategoriLomba->isNotEmpty())
        <nav class="flex flex-wrap gap-2 items-center" aria-label="Filter kategori lomba">
            <a href="{{ route('eo.events.peserta', array_filter(['event' => $event->id, 'q' => request('q')])) }}" @if(!request('kategori')) aria-current="page" @endif
                class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ !request('kategori') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300 hover:text-slate-900' }}">
                Semua kategori
            </a>
            @foreach($event->kategoriLomba as $kat)
            <a href="{{ route('eo.events.peserta', array_filter(['event' => $event->id, 'kategori' => $kat->id, 'q' => request('q')])) }}" @if(request('kategori') == $kat->id) aria-current="page" @endif
                class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ request('kategori') == $kat->id ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300 hover:text-slate-900' }}">
                {{ $kat->nama_kategori }}
            </a>
            @endforeach
        </nav>
        @endif

        <form method="GET" action="{{ route('eo.events.peserta', $event) }}" role="search" class="w-full lg:w-80">
            @if(request('kategori'))
                <input type="hidden" name="kategori" value="{{ request('kategori') }}">
            @endif
            <label for="cari-peserta" class="sr-only">Cari nama atau nomor pendaftaran</label>
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input id="cari-peserta" type="search" name="q" value="{{ request('q') }}" class="form-input pl-9" placeholder="Cari nama atau nomor pendaftaran">
            </div>
        </form>
    </div>

    @if(request('q'))
        <p class="text-sm text-slate-600 -mt-3">
            {{ $peserta->total() }} peserta cocok dengan "<span class="font-semibold text-slate-900">{{ request('q') }}</span>".
            <a href="{{ route('eo.events.peserta', array_filter(['event' => $event->id, 'kategori' => request('kategori')])) }}" class="font-semibold text-primary-700 underline decoration-primary-300 hover:decoration-current underline-offset-2">Hapus pencarian</a>
        </p>
    @endif

    @if($peserta->isEmpty())
        <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-14 px-6">
            @if(request()->hasAny(['q', 'kategori']))
                <p class="text-slate-900 font-bold mb-1">Tidak ada peserta yang cocok</p>
                <p class="text-sm text-slate-600 mb-5">Coba kata kunci lain atau pilih kategori yang berbeda.</p>
                <a href="{{ route('eo.events.peserta', $event) }}" class="btn-secondary">Tampilkan semua peserta</a>
            @elseif($event->kategoriLomba->isEmpty())
                <p class="text-slate-900 font-bold mb-1">Belum ada kategori lomba</p>
                <p class="text-sm text-slate-600">Client perlu menentukan kategori lomba sebelum peserta bisa didaftarkan.</p>
            @else
                <p class="text-slate-900 font-bold mb-1">Belum ada peserta</p>
                <p class="text-sm text-slate-600 mb-5">Unggah file CSV berisi data pendaftar, atau tambahkan peserta satu per satu.</p>
                <div class="flex flex-wrap gap-2 justify-center">
                    <a href="{{ route('eo.events.upload-csv', $event) }}" class="btn-primary">Unggah CSV</a>
                    <a href="{{ route('eo.events.peserta.create', $event) }}" class="btn-secondary">Tambah peserta</a>
                </div>
            @endif
        </div>
    @else
        {{-- Mobile: kartu --}}
        <ul class="md:hidden space-y-2">
            @foreach($peserta as $p)
            <li class="bg-white border border-slate-200 rounded-2xl p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900">{{ $p->nama_peserta }}</p>
                        <p class="num text-base font-bold text-slate-600">{{ $p->id_pendaftaran ?: 'Tanpa nomor' }}</p>
                    </div>
                    <span class="text-xs font-semibold px-2 py-0.5 bg-slate-100 text-slate-800 rounded-md shrink-0">{{ $p->kategori ?: '—' }}</span>
                </div>
                <p class="text-sm text-slate-700 mt-2">
                    {{ $p->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}, {{ $p->usia ?? '—' }} tahun, jersey {{ $p->ukuran_jersey ?: '—' }}
                </p>
                <div class="flex gap-2 mt-3">
                    <a href="{{ route('eo.peserta.edit', $p) }}" class="btn-secondary py-1.5 flex-1">Edit</a>
                    <form method="POST" action="{{ route('eo.peserta.destroy', $p) }}" class="flex-1"
                          data-confirm="Hapus {{ $p->nama_peserta }}?" data-confirm-detail="Peserta ini akan dihapus dari event dan tidak bisa dikembalikan." data-confirm-label="Hapus peserta">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-secondary py-1.5 w-full text-red-700 hover:bg-red-50 hover:border-red-300">Hapus</button>
                    </form>
                </div>
            </li>
            @endforeach
        </ul>

        {{-- Desktop: tabel --}}
        <div class="card hidden md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-600 border-b border-slate-200">
                        <th scope="col" class="pb-2 pr-4 font-semibold">No. pendaftaran</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Nama</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Kategori lomba</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Gender</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Usia</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Jersey</th>
                        <th scope="col" class="pb-2"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($peserta as $p)
                    <tr class="hover:bg-slate-50 tabular-nums">
                        <td class="py-2 pr-4 num text-base font-bold text-slate-900">{{ $p->id_pendaftaran ?: '—' }}</td>
                        <td class="py-2 pr-4 font-semibold text-slate-900">{{ $p->nama_peserta }}</td>
                        <td class="py-2 pr-4 text-slate-700">
                            <span class="text-xs font-semibold px-2 py-0.5 bg-slate-100 text-slate-800 rounded-md">{{ $p->kategori ?: '—' }}</span>
                        </td>
                        <td class="py-2 pr-4 text-slate-700">{{ $p->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                        <td class="py-2 pr-4 text-slate-700">{{ $p->usia ?? '—' }}</td>
                        <td class="py-2 pr-4 text-slate-700">{{ $p->ukuran_jersey ?: '—' }}</td>
                        <td class="py-2 text-right whitespace-nowrap">
                            <a href="{{ route('eo.peserta.edit', $p) }}" class="inline-flex px-2.5 py-1.5 rounded-lg text-sm font-semibold text-slate-700 hover:bg-slate-100">
                                Edit<span class="sr-only"> {{ $p->nama_peserta }}</span>
                            </a>
                            <form method="POST" action="{{ route('eo.peserta.destroy', $p) }}" class="inline"
                                  data-confirm="Hapus {{ $p->nama_peserta }}?" data-confirm-detail="Peserta ini akan dihapus dari event dan tidak bisa dikembalikan." data-confirm-label="Hapus peserta">
                                @csrf @method('DELETE')
                                <button type="submit" class="inline-flex px-2.5 py-1.5 rounded-lg text-sm font-semibold text-red-700 hover:bg-red-50">
                                    Hapus<span class="sr-only"> {{ $p->nama_peserta }}</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($peserta->hasPages())
            <div>{{ $peserta->links() }}</div>
        @endif
    @endif
</div>
@endsection
