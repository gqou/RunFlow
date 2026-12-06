@php $aktif = $user->status_akun === 'Aktif'; @endphp
<form method="POST" action="{{ route('eo.users.toggle-status', $user) }}"
      data-confirm="{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?"
      data-confirm-detail="{{ $aktif ? 'Pengguna ini tidak akan bisa masuk sampai akunnya diaktifkan lagi.' : 'Pengguna ini akan bisa masuk kembali.' }}"
      data-confirm-label="{{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}"
      data-confirm-danger="{{ $aktif ? 'true' : 'false' }}">
    @csrf @method('PATCH')
    <button type="submit" class="btn-secondary py-1.5 {{ $full ?? false ? 'w-full' : '' }} {{ $aktif ? 'text-red-700 hover:bg-red-50 hover:border-red-300' : '' }}">
        {{ $aktif ? 'Nonaktifkan' : 'Aktifkan' }}<span class="sr-only"> akun {{ $user->name }}</span>
    </button>
</form>
