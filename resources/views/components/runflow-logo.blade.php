{{--
    Logo RunFlow: nomor dada (bib) dengan dua lubang peniti, berisi huruf R yang kakinya
    berupa langkah lari oranye. Wordmark memakai Barlow Condensed miring, seperti tulisan di papan start.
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
    <svg class="{{ $s['mark'] }} shrink-0" viewBox="0 0 32 32" fill="none" aria-hidden="true" data-logo-mark="{{ $isLight ? 'light' : 'default' }}">
        @if($isLight)
            <rect x=".5" y=".5" width="31" height="31" rx="7.5" fill="#ffffff" fill-opacity=".08" stroke="#ffffff" stroke-opacity=".22"/>
        @else
            <rect width="32" height="32" rx="8" fill="#0e1b3d"/>
        @endif
        <rect x="6" y="6" width="20" height="20" rx="2.5" fill="#ffffff"/>
        <circle cx="9.4" cy="9.4" r="1.15" fill="#0e1b3d"/>
        <circle cx="22.6" cy="9.4" r="1.15" fill="#0e1b3d"/>
        <path d="M12 22.5V12.5h4.8a2.9 2.9 0 0 1 0 5.8H12" stroke="#0e1b3d" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M16.3 18.3l4.2 4.2" stroke="#f2620f" stroke-width="2.6" stroke-linecap="round"/>
    </svg>

    @if($showText)
        <div class="min-w-0">
            <span data-logo-word class="font-display italic font-extrabold uppercase tracking-wide {{ $s['name'] }} {{ $textClass }} block leading-[.85]">RunFlow</span>
            @if($subtitle)
                <span class="{{ $s['sub'] }} {{ $subClass }} font-medium mt-0.5 block {{ $hideSubtitleOnMobile ? 'hidden sm:block' : '' }}">{{ $subtitle }}</span>
            @endif
        </div>
    @endif
</{{ $tag }}>
