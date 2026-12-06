@php
    $display = match ($status) {
        'On Progress' => 'In Progress',
        default       => $status,
    };
    // Warna status sengaja dibedakan dari biru brand (primary) agar tidak tertukar dengan tombol/link.
    $classes = match ($status) {
        'Pending'                       => 'bg-amber-100 text-amber-800',
        'In Progress', 'On Progress'    => 'bg-teal-100 text-teal-800',
        'Completed', 'Done'             => 'bg-slate-100 text-slate-700',
        'Rejected', 'Cancelled'         => 'bg-red-100 text-red-800',
        default                         => 'bg-slate-100 text-slate-700',
    };
    $isDone = in_array($status, ['Completed', 'Done'], true);
    $isRejected = in_array($status, ['Rejected', 'Cancelled'], true);
@endphp
<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap {{ $classes }}">
    @if($isDone)
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
    @elseif($isRejected)
        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
    @else
        <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $display }}
</span>
