@props([
    'title',
    'back' => null,       // URL tombol kembali (opsional)
    'backLabel' => 'Kembali',
])

{{--
    Header halaman standar RunFlow.
    Slot: default = baris info di bawah judul (meta), `actions` = tombol di kanan.
--}}
<header {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6']) }}>
    <div class="flex items-start gap-3 min-w-0">
        @if($back)
            <a href="{{ $back }}"
               class="mt-1 inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-300 bg-white text-slate-600 hover:text-slate-900 hover:border-slate-400 transition shrink-0"
               aria-label="{{ $backLabel }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
        @endif
        <div class="min-w-0">
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight leading-none break-words">{{ $title }}</h1>
            @if(trim($slot) !== '')
                <div class="mt-2 text-sm text-slate-600 flex flex-wrap items-center gap-x-3 gap-y-1">{{ $slot }}</div>
            @endif
        </div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</header>
