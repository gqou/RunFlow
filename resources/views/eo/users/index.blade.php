@extends('layouts.app')
@section('title', 'Pengguna Client')
@section('nav_users', 'active')

@section('content')
<div class="space-y-6">
    <x-page-header title="Pengguna Client">
        Lihat riwayat event tiap Client, atau aktifkan dan nonaktifkan akunnya.
    </x-page-header>

    <form method="GET" action="{{ route('eo.users.index') }}" role="search" class="sm:w-96">
        <label for="cari-client" class="sr-only">Cari nama, email, atau instansi</label>
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input id="cari-client" type="search" name="q" value="{{ request('q') }}" class="form-input pl-9" placeholder="Cari nama, email, atau instansi">
        </div>
    </form>

    @if($users->isEmpty())
        <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-14 px-6">
            @if(request('q'))
                <p class="text-slate-900 font-bold mb-1">Tidak ada Client yang cocok dengan "{{ request('q') }}"</p>
                <p class="text-sm text-slate-600 mb-5">Coba kata kunci lain.</p>
                <a href="{{ route('eo.users.index') }}" class="btn-secondary">Tampilkan semua Client</a>
            @else
                <p class="text-slate-900 font-bold mb-1">Belum ada Client terdaftar</p>
                <p class="text-sm text-slate-600">Client yang mendaftar lewat halaman Daftar akan muncul di sini.</p>
            @endif
        </div>
    @else
        {{-- Mobile: kartu --}}
        <ul class="md:hidden space-y-2">
            @foreach($users as $user)
            <li class="bg-white border border-slate-200 rounded-2xl p-4">
                <a href="{{ route('eo.users.show', $user) }}" class="flex items-start gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center text-white font-bold shrink-0" aria-hidden="true">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-slate-900 group-hover:text-primary-700">{{ $user->name }}</p>
                        <p class="text-sm text-slate-600 truncate">{{ $user->clientProfile?->nama_instansi ?? $user->email }}</p>
                        <p class="text-xs text-slate-600 mt-1">{{ $user->events_count }} event, daftar {{ $user->created_at->locale('id')->translatedFormat('d M Y') }}</p>
                    </div>
                    @include('eo.users.partials.status-chip')
                </a>
                <div class="mt-3">@include('eo.users.partials.toggle-form', ['full' => true])</div>
            </li>
            @endforeach
        </ul>

        {{-- Desktop: tabel --}}
        <div class="card hidden md:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-600 border-b border-slate-200">
                        <th scope="col" class="pb-2 pr-4 font-semibold">Pengguna</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Instansi</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold text-right">Event</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Tanggal daftar</th>
                        <th scope="col" class="pb-2 pr-4 font-semibold">Status</th>
                        <th scope="col" class="pb-2"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $user)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-3 pr-4">
                            <a href="{{ route('eo.users.show', $user) }}" class="flex items-center gap-3 group">
                                <div class="w-9 h-9 rounded-xl bg-slate-900 flex items-center justify-center text-white text-sm font-bold shrink-0" aria-hidden="true">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 group-hover:text-primary-700 group-hover:underline">{{ $user->name }}</p>
                                    <p class="text-sm text-slate-600">{{ $user->email }}</p>
                                </div>
                            </a>
                        </td>
                        <td class="py-3 pr-4 text-slate-700">{{ $user->clientProfile?->nama_instansi ?? '—' }}</td>
                        <td class="py-3 pr-4 text-right num text-lg font-bold text-slate-900">{{ $user->events_count }}</td>
                        <td class="py-3 pr-4 text-slate-700 tabular-nums">{{ $user->created_at->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="py-3 pr-4">@include('eo.users.partials.status-chip')</td>
                        <td class="py-3 text-right">@include('eo.users.partials.toggle-form')</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    @endif
</div>
@endsection
