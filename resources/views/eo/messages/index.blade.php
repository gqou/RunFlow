@extends('layouts.app')
@section('title', 'Inbox Pesan')
@section('nav_messages', 'active')

@section('content')
<div class="max-w-2xl mx-auto space-y-4">

    <x-page-header title="Pesan">
        Diskusi dengan Client, dikelompokkan per event.
    </x-page-header>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

        @if($conversations->isEmpty())
            <div class="text-center py-14 px-6">
                <p class="text-slate-900 font-bold mb-1">Belum ada diskusi</p>
                <p class="text-slate-500 text-sm">Pesan dari Client akan muncul di sini</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($conversations as $event)
                @php
                    $lastMsg    = $event->messages->first();
                    $isMe       = $lastMsg->id_pengirim === auth()->id();
                    $initial    = strtoupper(substr($event->nama_event, 0, 1));
                    $unreadCnt  = $event->messages->where('id_pengirim', '!=', auth()->id())->whereNull('read_at')->whereNull('deleted_at')->count();
                    $hasUnread  = $unreadCnt > 0;
                @endphp
                <a href="{{ route('eo.events.show', ['event' => $event, 'open' => 'chat']) }}"
                   class="flex items-center gap-4 px-5 py-4 transition-colors group {{ $hasUnread ? 'bg-accent-50/60 hover:bg-accent-50 border-l-4 border-l-accent-500' : 'hover:bg-slate-50 border-l-4 border-l-transparent' }}">

                    {{-- Avatar event --}}
                    <div class="relative shrink-0">
                        <div class="w-11 h-11 bg-slate-900 rounded-xl flex items-center justify-center" aria-hidden="true">
                            <span class="font-display text-white font-bold text-xl">{{ $initial }}</span>
                        </div>
                        @if($hasUnread)
                            <span class="sr-only">Ada pesan baru.</span>
                        @endif
                    </div>

                    {{-- Isi percakapan --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <p class="text-sm truncate {{ $hasUnread ? 'font-bold text-slate-900' : 'font-semibold text-slate-800' }}">
                                {{ $event->nama_event }}
                            </p>
                            <span class="text-xs shrink-0 {{ $hasUnread ? 'text-accent-700 font-semibold' : 'text-slate-500' }} tabular-nums">
                                {{ $lastMsg->created_at->isToday()
                                    ? $lastMsg->created_at->format('H.i')
                                    : ($lastMsg->created_at->isYesterday()
                                        ? 'Kemarin'
                                        : $lastMsg->created_at->locale('id')->translatedFormat('d M')) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm truncate leading-snug {{ $hasUnread ? 'text-slate-900 font-medium' : 'text-slate-600' }}">
                                @if($isMe)
                                    <span class="text-slate-500">Anda: </span>
                                @endif
                                {{ $lastMsg->previewText() }}
                            </p>
                            @if($hasUnread)
                                <span class="shrink-0 inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 bg-accent-500 text-white text-xs font-bold rounded-full tabular-nums">
                                    {{ $unreadCnt > 99 ? '99+' : $unreadCnt }}
                                </span>
                            @endif
                        </div>
                        {{-- Sub-info: nama client --}}
                        @if($event->client)
                            <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $event->client->name }}</p>
                        @endif
                    </div>

                    {{-- Chevron --}}
                    <div class="shrink-0 text-slate-400 group-hover:text-slate-400 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </div>
                </a>
                @endforeach
            </div>
        @endif
    </div>

</div>
@endsection
