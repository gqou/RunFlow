@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <x-page-header title="Notifikasi">
        Pembaruan status pengajuan dan event Anda
        <x-slot:actions>
            <form method="POST" action="{{ route('client.notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn-secondary">Tandai semua dibaca</button>
        </form>
        </x-slot:actions>
    </x-page-header>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        @forelse($notifications as $notification)
            <form method="POST" action="{{ route('client.notifications.read', $notification) }}" data-no-busy class="border-b border-slate-100 last:border-b-0">
            @csrf
            <button type="submit"
               class="w-full text-left flex items-start gap-3 px-5 py-4 hover:bg-slate-50 transition border-l-4 {{ $notification->isUnread() ? 'border-l-accent-500 bg-accent-50/50' : 'border-l-transparent' }}">
                <div class="w-9 h-9 rounded-xl {{ $notification->isUnread() ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm {{ $notification->isUnread() ? 'font-semibold text-slate-900' : 'text-slate-700' }}">{{ $notification->pesan }}</p>
                    <p class="text-xs text-slate-600 mt-1">{{ $notification->created_at->locale('id')->diffForHumans() }}@if($notification->isUnread())<span class="sr-only">, belum dibaca</span>@endif</p>
                </div>
                @if($notification->isUnread())
                    <span class="w-2.5 h-2.5 rounded-full bg-accent-500 mt-2 shrink-0" aria-hidden="true"></span>
                @endif
            </button>
            </form>
        @empty
            <div class="text-center py-14 px-6">
                <p class="text-slate-900 font-bold mb-1">Belum ada notifikasi</p>
                <p class="text-sm text-slate-600">Kabar tentang pengajuan dan event akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
