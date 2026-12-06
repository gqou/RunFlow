@props([
    'event',
    'compact' => false,
])

{{-- Versi statis dari kartu event di client/dashboard.blade.php (untuk landing page) --}}
<div class="bg-white border border-slate-200 rounded-2xl {{ $compact ? 'p-3' : 'p-5' }}">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0 flex-1">
            <h3 class="font-bold text-slate-900 truncate {{ $compact ? 'text-xs' : 'text-sm' }}">{{ $event['nama'] }}</h3>
            <p class="text-slate-600 mt-0.5 {{ $compact ? 'text-xs' : 'text-xs' }}">{{ $event['kategori'] }}, {{ $event['tanggal'] }}</p>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            @if(!empty($event['days_until']) && !in_array($event['status'], ['Completed', 'Rejected', 'Done', 'Cancelled']))
                <span class="num font-bold leading-none text-accent-600 {{ $compact ? 'text-sm' : 'text-lg' }}">D-{{ $event['days_until'] }}</span>
            @endif
            @include('components.status-badge', ['status' => $event['status']])
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 {{ $compact ? 'mt-2.5' : 'mt-4' }}">
        <div>
            <div class="flex items-baseline justify-between mb-1 {{ $compact ? 'text-xs' : 'text-xs' }}">
                <span class="font-semibold text-slate-600">Tahapan</span>
                <span class="text-slate-600 tabular-nums">{{ $event['progress_done'] }}/{{ $event['progress_total'] }}</span>
            </div>
            <div class="flex gap-0.5">
                @for($i = 0; $i < $event['progress_total']; $i++)
                    <div class="{{ $compact ? 'h-1.5' : 'h-2' }} flex-1 first:rounded-l-full last:rounded-r-full {{ $i < $event['progress_done'] ? 'bg-primary-600' : 'bg-slate-200' }}"></div>
                @endfor
            </div>
        </div>
        <div>
            <div class="flex items-baseline justify-between mb-1 {{ $compact ? 'text-xs' : 'text-xs' }}">
                <span class="font-semibold text-slate-600">Peserta</span>
                <span class="text-slate-600 tabular-nums">{{ number_format($event['peserta_count'], 0, ',', '.') }} / {{ number_format($event['target_peserta'], 0, ',', '.') }}</span>
            </div>
            <div class="{{ $compact ? 'h-1.5' : 'h-2' }} bg-slate-200 rounded-full overflow-hidden">
                <div class="h-full rounded-full bg-primary-400" style="width: {{ $event['peserta_percent'] }}%"></div>
            </div>
        </div>
    </div>
</div>
