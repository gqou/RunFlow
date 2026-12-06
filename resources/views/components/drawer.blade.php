@props([
    'id',
    'title',
    'subtitle' => null,
    'accent' => 'primary',
])

@php
    $accentMap = [
        'primary' => [
            'icon' => 'bg-night-900',
            'ring' => 'focus:ring-primary-400',
        ],
        'purple' => [
            'icon' => 'bg-night-900',
            'ring' => 'focus:ring-primary-400',
        ],
        'accent' => [
            'icon' => 'bg-accent-500',
            'ring' => 'focus:ring-accent-400',
        ],
    ];
    $theme = $accentMap[$accent] ?? $accentMap['primary'];
@endphp

<div id="{{ $id }}"
     class="drawer-root fixed inset-0 z-[100] hidden"
     style="z-index: 100;"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $id }}-title">
    <div class="drawer-overlay absolute inset-0 bg-slate-900/40 backdrop-blur-[1px] transition-opacity"
         data-drawer-close="{{ $id }}"></div>

    <div class="drawer-panel fixed top-0 right-0 bottom-0 h-[100dvh] max-h-[100dvh] w-full max-w-lg bg-white shadow-2xl flex flex-col transition-transform duration-200 ease-out translate-x-full overflow-hidden rounded-none">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between shrink-0 bg-white">
            <div class="flex items-center gap-3 min-w-0">
                @if(isset($icon))
                    <div class="w-10 h-10 {{ $theme['icon'] }} rounded-xl flex items-center justify-center shrink-0 text-white">
                        {{ $icon }}
                    </div>
                @endif
                <div class="min-w-0">
                    <p id="{{ $id }}-title" class="font-bold text-slate-900 text-base leading-tight truncate">{{ $title }}</p>
                    @if($subtitle)
                        <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            <button type="button"
                    data-drawer-close="{{ $id }}"
                    class="w-9 h-9 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-600 hover:border-slate-300 flex items-center justify-center transition-all shrink-0 {{ $theme['ring'] }} focus:outline-hidden focus:ring-2"
                    aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="flex-1 min-h-0 flex flex-col">
            {{ $slot }}
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
(function () {
    document.querySelectorAll('.drawer-root').forEach((el) => {
        if (el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
    });
})();
</script>
@endpush
@endonce
