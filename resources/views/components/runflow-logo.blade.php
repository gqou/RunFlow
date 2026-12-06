{{--
    Logo RunFlow: gelombang lintasan dengan panah ke depan, di kotak navy.
    Wordmark memakai Barlow Condensed miring, seperti tulisan di papan start.
    Versi file (favicon): public/logo.svg.
--}}
@props([
    'size' => 'md',
    'variant' => 'default',   // default: di latar terang · light: di latar gelap (navbar, panel auth)
    'showText' => true,
    'subtitle' => null,
    'hideSubtitleOnMobile' => false,
    'href' => null,
])

@php
    $sizes = [
        'sm' => ['mark' => 'w-8 h-8',  'name' => 'text-[1.45rem]', 'sub' => 'text-xs'],
        'md' => ['mark' => 'w-10 h-10', 'name' => 'text-[1.7rem]', 'sub' => 'text-xs'],
        'lg' => ['mark' => 'w-11 h-11', 'name' => 'text-[1.95rem]', 'sub' => 'text-xs'],
    ];
    $s = $sizes[$size] ?? $sizes['md'];

    $isLight = $variant === 'light';
    $textClass = $isLight ? 'text-white' : 'text-night-900';
    $subClass = $isLight ? 'text-white/70' : 'text-slate-500';
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 group' . ($href ? ' hover:opacity-90 transition-opacity' : '')]) }}
>
    <div class="{{ $s['mark'] }} rounded-xl flex items-center justify-center shrink-0 {{ $isLight ? 'bg-white/10 border border-white/20' : 'bg-linear-to-br from-primary-500 to-primary-800 shadow-xs shadow-primary-900/20' }}">
        <svg class="w-[58%] h-[58%] text-white" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            {{-- Gelombang lintasan dengan panah ke depan --}}
            <path d="M4 16.5C8.5 13 15.5 13 20 16.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <path d="M4 12C8.5 8.5 15.5 8.5 20 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <path d="M4 7.5C8.5 4 15.5 4 20 7.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" opacity="0.45"/>
            <path d="M17 7.5L20 7.5L20 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="20" cy="7.5" r="1.75" fill="currentColor"/>
        </svg>
    </div>

    @if($showText)
        <div class="min-w-0">
            <span class="font-display italic font-extrabold uppercase tracking-wide {{ $s['name'] }} {{ $textClass }} block leading-[.85]">RunFlow</span>
            @if($subtitle)
                <span class="{{ $s['sub'] }} {{ $subClass }} font-medium mt-0.5 block {{ $hideSubtitleOnMobile ? 'hidden sm:block' : '' }}">{{ $subtitle }}</span>
            @endif
        </div>
    @endif
</{{ $tag }}>
