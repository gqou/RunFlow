@props(['name', 'count' => null])
{{-- Satu tombol tab. Dipakai di dalam <div role="tablist"> pada container [data-tabs]. --}}
<button type="button" role="tab" id="tab-{{ $name }}" data-tab="{{ $name }}" aria-controls="panel-{{ $name }}" aria-selected="false"
        class="relative shrink-0 px-4 py-3 text-sm font-semibold text-slate-600 hover:text-slate-900 transition-colors
               aria-selected:text-slate-900 after:absolute after:inset-x-3 after:bottom-0 after:h-[3px] after:rounded-full after:bg-transparent aria-selected:after:bg-slate-900
               focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-inset rounded-t-lg">
    {{ $slot }}
    @if(! is_null($count))
        <span class="ml-1 num text-base text-slate-500">{{ $count }}</span>
    @endif
</button>
