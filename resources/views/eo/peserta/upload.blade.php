@extends('layouts.app')
@section('title', 'Upload Data Peserta')
@section('nav_peserta', 'active')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <x-page-header title="Unggah data peserta" :back="route('eo.events.show', $event)" back-label="Kembali ke event">
        {{ $event->nama_event }}
    </x-page-header>

    @if($event->kategoriLomba->isEmpty())
    <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl px-4 py-3 text-sm text-slate-800">
        <p class="font-semibold">Kategori lomba belum ada</p>
        <p class="mt-1 text-slate-700">Client perlu menentukan kategori lomba sebelum data peserta bisa diunggah.</p>
    </div>
    @else
    <section class="card space-y-6">
        <ol class="space-y-6">
            <li class="flex gap-4">
                <span class="num w-8 h-8 rounded-lg bg-slate-900 text-white text-lg font-bold flex items-center justify-center shrink-0" aria-hidden="true">1</span>
                <div class="min-w-0 flex-1">
                    <h2 class="font-bold text-slate-900">Siapkan file dari template</h2>
                    <p class="text-sm text-slate-600 mt-1">Kolom <code class="text-xs bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded-sm">kategori</code> harus sama persis dengan salah satu kategori berikut:</p>
                    <ul class="flex flex-wrap gap-2 mt-3">
                        @foreach($event->kategoriLomba as $kat)
                        <li class="text-sm px-3 py-1 rounded-lg border border-slate-200 bg-slate-50">
                            <span class="font-semibold text-slate-900">{{ $kat->nama_kategori }}</span>
                            <span class="text-slate-600">kuota {{ $kat->kuota }}</span>
                        </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('eo.events.peserta-template', $event) }}" class="btn-secondary mt-4">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Unduh template CSV
                    </a>
                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer font-semibold text-slate-800">Lihat aturan setiap kolom</summary>
                        <dl class="mt-3 space-y-2 text-slate-700 border-l-2 border-slate-200 pl-4">
                            <div><dt class="inline font-semibold text-slate-900">Urutan kolom:</dt> <dd class="inline"><code class="text-xs break-all">id_pendaftaran, nama_peserta, gender, usia, kategori, ukuran_jersey, waktu_daftar, nominal_pembayaran</code></dd></div>
                            <div><dt class="inline font-semibold text-slate-900">gender:</dt> <dd class="inline">L atau P</dd></div>
                            <div><dt class="inline font-semibold text-slate-900">usia:</dt> <dd class="inline">angka, wajib diisi</dd></div>
                            <div><dt class="inline font-semibold text-slate-900">nominal_pembayaran:</dt> <dd class="inline">angka dalam rupiah tanpa titik, mis. 150000. Kosongkan jika gratis.</dd></div>
                        </dl>
                    </details>
                </div>
            </li>
            <li class="flex gap-4">
                <span class="num w-8 h-8 rounded-lg bg-slate-900 text-white text-lg font-bold flex items-center justify-center shrink-0" aria-hidden="true">2</span>
                <form id="form-impor" method="POST" action="{{ route('eo.events.upload-csv.store', $event) }}" enctype="multipart/form-data" class="min-w-0 flex-1 space-y-4"
                      data-busy-label="Mengimpor peserta…">
                    @csrf
                    <div>
                        <label for="csv_file" class="font-bold text-slate-900 block">Unggah file</label>
                        <p class="text-sm text-slate-600 mt-1 mb-3">CSV atau Excel (.xlsx), maksimal 5 MB. Kalau file Excel gagal dibaca, simpan ulang sebagai CSV.</p>
                        <input id="csv_file" type="file" name="csv_file" accept=".csv,.txt,.xlsx,.xls" required
                            class="block w-full text-sm text-slate-700 border border-slate-300 rounded-xl bg-white file:mr-3 file:border-0 file:bg-slate-900 file:text-white file:font-semibold file:px-4 file:py-2.5 file:rounded-l-xl cursor-pointer">
                        @error('csv_file')<p class="text-sm text-red-700 mt-1">{{ $message }}</p>@enderror
                    </div>
                    @php $jumlahLama = $event->peserta()->count(); @endphp
                    @if($jumlahLama > 0)
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-900 mb-2">Event ini sudah punya {{ number_format($jumlahLama, 0, ',', '.') }} peserta. Apa yang dilakukan dengan file ini?</legend>
                        <div class="space-y-2">
                            <label class="flex gap-3 items-start border border-slate-300 rounded-xl px-4 py-3 cursor-pointer has-[:checked]:border-slate-900 has-[:checked]:bg-slate-50">
                                <input type="radio" name="mode" value="tambah" class="mt-1 accent-slate-900" @checked(old('mode', 'tambah') === 'tambah')>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">Tambahkan ke data yang ada</span>
                                    <span class="block text-sm text-slate-600">Nomor pendaftaran yang sudah tersimpan akan dilewati, jadi tidak ada peserta ganda.</span>
                                </span>
                            </label>
                            <label class="flex gap-3 items-start border border-slate-300 rounded-xl px-4 py-3 cursor-pointer has-[:checked]:border-red-600 has-[:checked]:bg-red-50/60">
                                <input type="radio" name="mode" value="ganti" class="mt-1 accent-red-600" @checked(old('mode') === 'ganti')>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">Ganti semua peserta</span>
                                    <span class="block text-sm text-slate-600">{{ number_format($jumlahLama, 0, ',', '.') }} peserta lama dihapus lalu diganti isi file. Kalau file tidak menghasilkan satu peserta pun, data lama tetap aman.</span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                    @endif
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary">Impor peserta</button>
                        <a href="{{ route('eo.events.show', $event) }}" class="btn-secondary">Batal</a>
                    </div>
                </form>
            </li>
        </ol>
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Konfirmasi hanya diminta kalau EO memilih "Ganti semua peserta".
    (function () {
        const form = document.getElementById('form-impor');
        if (!form) return;
        const sync = () => {
            const ganti = form.querySelector('input[name="mode"][value="ganti"]')?.checked;
            if (ganti) {
                form.dataset.confirm = 'Ganti semua peserta?';
                form.dataset.confirmDetail = 'Peserta lama dihapus dan diganti isi file ini. Tindakan ini tidak bisa dibatalkan.';
                form.dataset.confirmLabel = 'Ganti peserta';
            } else {
                delete form.dataset.confirm;
            }
        };
        form.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
