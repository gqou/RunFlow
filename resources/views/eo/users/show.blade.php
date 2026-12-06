@extends('layouts.app')
@section('title', $user->name . ' — Pengguna Client')
@section('nav_users', 'active')

@section('content')
@php $profil = $user->clientProfile; @endphp
<div class="space-y-6">
    <x-page-header :title="$profil?->nama_instansi ?: $user->name" :back="route('eo.users.index')" back-label="Kembali ke daftar Client">
        <span>{{ $user->name }}</span>
        <span>Terdaftar {{ $user->created_at->locale('id')->translatedFormat('d F Y') }}</span>
        @include('eo.users.partials.status-chip')
        <x-slot:actions>
            @include('eo.users.partials.toggle-form')
        </x-slot:actions>
    </x-page-header>

    <dl class="grid grid-cols-2 lg:grid-cols-4 bg-white border border-slate-200 rounded-2xl overflow-hidden divide-x divide-y lg:divide-y-0 divide-slate-200">
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Total event</dt>
            <dd class="num text-4xl font-bold text-slate-900 mt-1">{{ $ringkasan['total'] }}</dd>
            <dd class="text-xs text-slate-600 mt-1">{{ $ringkasan['aktif'] }} aktif, {{ $ringkasan['selesai'] }} selesai{{ $ringkasan['ditolak'] ? ', ' . $ringkasan['ditolak'] . ' ditolak' : '' }}</dd>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Total peserta</dt>
            <dd class="num text-4xl font-bold text-slate-900 mt-1">{{ number_format($ringkasan['peserta'], 0, ',', '.') }}</dd>
            <dd class="text-xs text-slate-600 mt-1">dari semua event</dd>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Rating untuk EO</dt>
            <dd class="mt-1">
                @if($ringkasan['rating'] !== null)
                    <span class="num text-4xl font-bold text-slate-900">{{ number_format($ringkasan['rating'], 1, ',', '.') }}</span>
                    <span class="num text-base font-semibold text-slate-500">/ 5</span>
                @else
                    <span class="num text-4xl font-bold text-slate-400">—</span>
                @endif
            </dd>
            <dd class="text-xs text-slate-600 mt-1">{{ $reviews->count() }} penilaian</dd>
        </div>
        <div class="px-5 py-4">
            <dt class="text-sm text-slate-600">Kontak</dt>
            <dd class="text-sm font-semibold text-slate-900 mt-2 break-all">{{ $user->email }}</dd>
            <dd class="text-sm text-slate-700 tabular-nums">{{ $profil?->no_hp ?: 'Nomor HP belum diisi' }}</dd>
        </div>
    </dl>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 space-y-3 min-w-0" aria-labelledby="judul-riwayat">
            <h2 id="judul-riwayat" class="text-lg font-bold text-slate-900">Riwayat event</h2>
            @forelse($events as $event)
                @php
                    $total = $event->progress->count();
                    $done = $event->progress->where('status_tahapan', 'Done')->count();
                @endphp
                <a href="{{ route('eo.events.show', $event) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 hover:border-primary-300 transition group">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 group-hover:text-primary-700">{{ $event->nama_event }}</p>
                            <p class="text-sm text-slate-600 mt-0.5">
                                {{ $event->kategori_event }}, {{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }},
                                <span class="tabular-nums">{{ number_format($event->peserta_count, 0, ',', '.') }} / {{ number_format($event->target_peserta, 0, ',', '.') }} peserta</span>@if($total > 0), {{ $done }} dari {{ $total }} tahapan selesai @endif
                            </p>
                        </div>
                        @include('components.status-badge', ['status' => $event->status_event])
                    </div>
                </a>
            @empty
                <div class="bg-white border border-dashed border-slate-300 rounded-2xl text-center py-10 px-6">
                    <p class="text-slate-900 font-bold mb-1">Belum pernah mengajukan event</p>
                    <p class="text-sm text-slate-600">Pengajuan dari Client ini akan muncul di sini.</p>
                </div>
            @endforelse
        </section>

        <aside class="space-y-4 min-w-0">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="font-bold text-slate-900 mb-3">Profil instansi</h2>
                <dl class="text-sm space-y-3">
                    <div><dt class="text-slate-600">Nama instansi</dt><dd class="font-semibold text-slate-900">{{ $profil?->nama_instansi ?: '—' }}</dd></div>
                    <div><dt class="text-slate-600">PIC</dt><dd class="font-semibold text-slate-900">{{ $profil?->nama_pic ?: '—' }}</dd></div>
                    <div><dt class="text-slate-600">Alamat</dt><dd class="text-slate-900 whitespace-pre-line">{{ $profil?->alamat ?: '—' }}</dd></div>
                </dl>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <h2 class="font-bold text-slate-900 mb-3">Penilaian dari Client ini</h2>
                @forelse($reviews as $review)
                    <figure class="py-3 border-t border-slate-100 first-of-type:border-t-0 first-of-type:pt-0">
                        <p class="text-sm"><span class="num text-xl font-bold text-slate-900">{{ $review->rating }}</span><span class="text-slate-500"> / 5</span>
                            <span class="text-slate-600">untuk {{ $review->event?->nama_event ?? 'event terhapus' }}</span></p>
                        @if($review->komentar)
                            <blockquote class="text-sm text-slate-700 mt-1">{{ $review->komentar }}</blockquote>
                        @endif
                    </figure>
                @empty
                    <p class="text-sm text-slate-600">Belum ada penilaian. Client bisa menilai setelah event selesai.</p>
                @endforelse
            </div>
        </aside>
    </div>
</div>
@endsection
