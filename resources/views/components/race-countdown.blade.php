{{--
    Hitung mundur race day. Sebelum hari H: "D-31". Di hari H sebelum flag-off: jam:menit menuju flag-off,
    diperbarui tiap 30 detik. Sesudah flag-off atau event selesai: teks status.
--}}
@props(['event', 'size' => 'text-4xl'])
@php
    $daysUntil = (int) now()->startOfDay()->diffInDays($event->tanggal_event, false);
    $isActive = ! in_array($event->status_event, ['Completed', 'Rejected'], true);
    $flagOff = $event->flagOffAt();
    $menujuFlagOff = $isActive && $daysUntil === 0 && $flagOff && $flagOff->isFuture();
@endphp
@if($menujuFlagOff)
    @php $sisa = (int) now()->diffInMinutes($flagOff); @endphp
    <dd class="num {{ $size }} font-bold text-accent-600 mt-1 tabular-nums" data-flagoff="{{ $flagOff->toIso8601String() }}">
        {{ sprintf('%02d:%02d', intdiv($sisa, 60), $sisa % 60) }}
    </dd>
    <p class="text-xs text-slate-600 mt-1">menuju flag-off pukul {{ $flagOff->format('H.i') }}</p>
    @once
    @push('scripts')
    <script>
    (function () {
        function tick() {
            document.querySelectorAll('[data-flagoff]').forEach(function (el) {
                const sisa = Math.max(0, Math.floor((new Date(el.dataset.flagoff) - new Date()) / 60000));
                el.textContent = sisa > 0
                    ? String(Math.floor(sisa / 60)).padStart(2, '0') + ':' + String(sisa % 60).padStart(2, '0')
                    : 'Flag-off!';
            });
        }
        setInterval(tick, 30000);
    })();
    </script>
    @endpush
    @endonce
@elseif($isActive && $daysUntil === 0)
    <dd class="num {{ $size }} font-bold text-accent-600 mt-1">Race day</dd>
    <p class="text-xs text-slate-600 mt-1">Hari ini{{ $flagOff ? ', flag-off pukul ' . $flagOff->format('H.i') : '' }}</p>
@elseif($isActive && $daysUntil > 0)
    <dd class="num {{ $size }} font-bold text-accent-600 mt-1">D-{{ $daysUntil }}</dd>
    <p class="text-xs text-slate-600 mt-1">
        {{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }}{{ $flagOff ? ', flag-off ' . $flagOff->format('H.i') : '' }}
    </p>
@elseif($event->status_event === 'Completed')
    <dd class="num {{ $size }} font-bold text-slate-900 mt-1">Finish</dd>
    <p class="text-xs text-slate-600 mt-1">{{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }}</p>
@else
    <dd class="num {{ $size }} font-bold text-slate-400 mt-1">—</dd>
    <p class="text-xs text-slate-600 mt-1">{{ $event->tanggal_event->locale('id')->translatedFormat('d M Y') }}</p>
@endif
