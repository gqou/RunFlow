{{--
    Tahapan digambar sebagai rute lomba: Start → checkpoint (tiap tahapan) → Finish.
    Segmen sebelum checkpoint terisi kalau checkpoint itu sudah selesai.
--}}
@props(['progress', 'daysUntil' => null])
@php
    $cps = collect($progress)->sortBy('urutan')->values();
    $total = $cps->count();
    $done = $cps->where('status_tahapan', 'Done')->count();
    $sekarangIdx = $cps->search(fn ($p) => $p->status_tahapan !== 'Done');
    $sekarang = $sekarangIdx === false ? null : $cps[$sekarangIdx];
    $label = fn ($s) => match ($s) { 'Done' => 'selesai', 'In Progress', 'On Progress' => 'berjalan', default => 'belum dimulai' };
@endphp
@if($total > 0)
<figure {{ $attributes->merge(['class' => 'rounded-xl bg-slate-50 border border-slate-200 px-4 pt-4 pb-3']) }}>
    <ol class="flex items-center" aria-label="Rute tahapan: {{ $done }} dari {{ $total }} checkpoint selesai">
        <li class="flex flex-col items-center shrink-0" aria-hidden="true">
            <span class="w-3 h-7 rounded-xs bg-primary-600"></span>
        </li>
        @foreach($cps as $i => $cp)
            @php
                $st = $cp->status_tahapan;
                $isDone = $st === 'Done';
                $isRun = in_array($st, ['In Progress', 'On Progress'], true);
            @endphp
            <li class="flex-1 flex items-center min-w-0" title="CP{{ $i + 1 }}: {{ $cp->nama_tahapan }} ({{ $label($st) }})">
                <span class="flex-1 mx-1 {{ $isDone ? 'h-1 rounded-full bg-primary-600' : 'border-t-2 border-dashed border-slate-300' }}" aria-hidden="true"></span>
                <span class="num shrink-0 w-7 h-7 rounded-full flex items-center justify-center text-sm font-bold
                    {{ $isDone ? 'bg-primary-600 text-white' : ($isRun ? 'bg-white border-2 border-teal-600 text-teal-800 ring-4 ring-teal-600/15' : 'bg-white border-2 border-slate-300 text-slate-500') }}">
                    {{ $i + 1 }}
                </span>
                <span class="sr-only">Checkpoint {{ $i + 1 }}, {{ $cp->nama_tahapan }}, {{ $label($st) }}.</span>
            </li>
        @endforeach
        <li class="flex-1 flex items-center min-w-0 max-w-16" aria-hidden="true">
            <span class="flex-1 mx-1 {{ $done === $total ? 'h-1 rounded-full bg-primary-600' : 'border-t-2 border-dashed border-slate-300' }}"></span>
            <span class="shrink-0 w-6 h-7 rounded-xs border border-slate-900"
                  style="background: repeating-conic-gradient(#0e1b3d 0 25%, #fff 0 50%) 0 0 / 6px 6px;"></span>
        </li>
    </ol>
    <figcaption class="mt-3 flex items-baseline justify-between gap-3 text-sm">
        <span class="font-semibold text-slate-900">Start</span>
        <span class="text-center text-slate-700 min-w-0">
            @if($sekarang)
                Sekarang di <span class="font-semibold text-slate-900">CP{{ $sekarangIdx + 1 }}, {{ $sekarang->nama_tahapan }}</span>
            @else
                Semua checkpoint selesai, siap race day
            @endif
        </span>
        <span class="font-semibold text-slate-900 whitespace-nowrap">
            Finish
            @if($daysUntil !== null && $daysUntil >= 0)
                <span class="num text-accent-600 ml-1">D-{{ $daysUntil }}</span>
            @endif
        </span>
    </figcaption>
</figure>
@endif
