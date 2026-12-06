<span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full {{ $user->status_akun === 'Aktif' ? 'bg-teal-100 text-teal-800' : 'bg-slate-200 text-slate-700' }}">
    <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ $user->status_akun }}
</span>
