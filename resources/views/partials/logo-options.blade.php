{{--
    SEMENTARA — perbandingan pilihan logo RunFlow. Hanya di-include saat APP_ENV=local.
    Klik "Coba di halaman ini" untuk mengganti logo di navbar & footer landing page secara langsung.
    Hapus partial ini (dan @include-nya di welcome.blade.php) setelah logo dipilih.
--}}
@php
    $opsi = [
        'D' => [
            'nama' => 'Bib + R melangkah',
            'ket' => 'Nomor dada dengan dua lubang peniti, kaki huruf R oranye seperti langkah. Dipakai sekarang.',
            'bg' => '#0e1b3d',
            'body' => '<rect x="6" y="6" width="20" height="20" rx="2.5" fill="#fff"/><circle cx="9.4" cy="9.4" r="1.15" fill="#0e1b3d"/><circle cx="22.6" cy="9.4" r="1.15" fill="#0e1b3d"/><path d="M12 22.5V12.5h4.8a2.9 2.9 0 0 1 0 5.8H12" stroke="#0e1b3d" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M16.3 18.3l4.2 4.2" stroke="#f2620f" stroke-width="2.6" stroke-linecap="round"/>',
        ],
        'C' => [
            'nama' => 'R melangkah',
            'ket' => 'Huruf R tebal dengan kaki oranye. Paling bersih dan paling jelas di ukuran kecil.',
            'bg' => '#1f3a75',
            'body' => '<path d="M10 25V7.5h7.5a5.25 5.25 0 0 1 0 10.5H10" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M16.5 18l7 7" stroke="#f2620f" stroke-width="3.2" stroke-linecap="round"/>',
        ],
        'A' => [
            'nama' => 'Bib dengan pita',
            'ket' => 'Nomor dada dengan pita oranye di atas. Catatan: sekilas mirip ikon kalender.',
            'bg' => '#1f3a75',
            'body' => '<rect x="5" y="6.5" width="22" height="19" rx="2.5" fill="#fff"/><path d="M5 9a2.5 2.5 0 0 1 2.5-2.5h17A2.5 2.5 0 0 1 27 9v2H5z" fill="#f2620f"/><circle cx="8.3" cy="9" r="1.1" fill="#1f3a75"/><circle cx="23.7" cy="9" r="1.1" fill="#1f3a75"/><path d="M11.5 22.5V14h5a2.8 2.8 0 0 1 0 5.6h-5M16 19.6l4.5 2.9" stroke="#0e1b3d" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>',
        ],
        'B' => [
            'nama' => 'Lintasan ke finish',
            'ket' => 'Tiga garis lintasan menuju bendera finish kotak-kotak. Catatan: di 16px mirip ikon menu.',
            'bg' => '#1f3a75',
            'body' => '<path d="M6 23.5h10.5M8.5 16h10.5M11 8.5h10.5" stroke="#fff" stroke-width="3" stroke-linecap="round"/><rect x="23" y="6" width="4" height="20" rx="1" fill="#fff"/><path d="M23 6h2v2.5h-2zM25 8.5h2V11h-2zM23 11h2v2.5h-2zM25 13.5h2V16h-2zM23 16h2v2.5h-2zM25 18.5h2V21h-2zM23 21h2v2.5h-2zM25 23.5h2V26h-2z" fill="#0e1b3d"/>',
        ],
        'L' => [
            'nama' => 'Logo lama',
            'ket' => 'Gelombang lintasan dengan panah, sebagai pembanding.',
            'bg' => '#1f3a75',
            'body' => '<g transform="translate(4 4)"><path d="M4 16.5C8.5 13 15.5 13 20 16.5M4 12C8.5 8.5 15.5 8.5 20 12" stroke="#fff" stroke-width="2" stroke-linecap="round"/><path d="M4 7.5C8.5 4 15.5 4 20 7.5" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".45"/><path d="M17 7.5h3v3" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="20" cy="7.5" r="1.75" fill="#fff"/></g>',
        ],
    ];
    $mark = fn ($o, $size) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 32 32" fill="none" aria-hidden="true"><rect width="32" height="32" rx="8" fill="'.$o['bg'].'"/>'.$o['body'].'</svg>';
@endphp

<section id="pilihan-logo" class="py-14 px-4 sm:px-6 bg-amber-50 border-y border-amber-200" aria-labelledby="h-pilihan-logo">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-8">
            <div>
                <p class="text-xs font-semibold text-amber-800 mb-1">Hanya tampil di lokal, tidak ikut ke production</p>
                <h2 id="h-pilihan-logo" class="font-display text-4xl font-bold text-slate-900 uppercase leading-none">Pilihan logo</h2>
                <p class="text-slate-700 mt-2 max-w-2xl">Klik <span class="font-semibold">Coba di halaman ini</span> untuk mengganti logo di navbar dan footer. Gulir ke atas atau ke bawah untuk melihat hasilnya.</p>
            </div>
            <fieldset class="shrink-0">
                <legend class="text-sm font-semibold text-slate-900 mb-1.5">Gaya tulisan</legend>
                <div class="inline-flex bg-white border border-slate-300 rounded-xl p-1 gap-1" role="radiogroup">
                    <label class="px-3 py-1.5 rounded-lg text-sm font-semibold cursor-pointer has-[:checked]:bg-night-900 has-[:checked]:text-white text-slate-700">
                        <input type="radio" name="logo-word" value="condensed" class="sr-only" checked> <span class="font-display italic font-extrabold uppercase text-base">Runflow</span>
                    </label>
                    <label class="px-3 py-1.5 rounded-lg text-sm font-semibold cursor-pointer has-[:checked]:bg-night-900 has-[:checked]:text-white text-slate-700">
                        <input type="radio" name="logo-word" value="sans" class="sr-only"> <span class="font-extrabold tracking-tight">RunFlow</span>
                    </label>
                </div>
            </fieldset>
        </div>

        <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($opsi as $kode => $o)
            <li class="bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col" data-logo-option="{{ $kode }}">
                <div class="grid grid-cols-2">
                    <div class="flex items-center justify-center py-6 bg-white">{!! $mark($o, 72) !!}</div>
                    <div class="flex items-center justify-center py-6 bg-night-900">{!! $mark($o, 72) !!}</div>
                </div>
                <div class="px-5 py-4 border-t border-slate-100 flex-1 flex flex-col">
                    <div class="flex items-center gap-3 mb-2" aria-label="Ukuran kecil">
                        {!! $mark($o, 16) !!} {!! $mark($o, 24) !!} {!! $mark($o, 32) !!}
                        <span class="text-xs text-slate-500">16, 24, 32 px</span>
                    </div>
                    <h3 class="font-bold text-slate-900"><span class="num text-slate-500 mr-1">{{ $kode }}</span> {{ $o['nama'] }}</h3>
                    <p class="text-sm text-slate-600 mt-1 flex-1">{{ $o['ket'] }}</p>
                    <button type="button" class="btn-secondary mt-4 w-full" data-logo-try="{{ $kode }}" aria-pressed="{{ $kode === 'D' ? 'true' : 'false' }}">
                        {{ $kode === 'D' ? 'Sedang dipakai' : 'Coba di halaman ini' }}
                    </button>
                </div>
            </li>
            @endforeach
        </ul>
    </div>
</section>

<script>
(function () {
    const OPSI = @json(collect($opsi)->map(fn ($o) => ['bg' => $o['bg'], 'body' => $o['body']]));
    const bgRect = (variant, color) => variant === 'light'
        ? '<rect x=".5" y=".5" width="31" height="31" rx="7.5" fill="#ffffff" fill-opacity=".08" stroke="#ffffff" stroke-opacity=".22"/>'
        : '<rect width="32" height="32" rx="8" fill="' + color + '"/>';

    document.querySelectorAll('[data-logo-try]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const o = OPSI[btn.dataset.logoTry];
            document.querySelectorAll('[data-logo-mark]').forEach(function (svg) {
                svg.innerHTML = bgRect(svg.dataset.logoMark, o.bg) + o.body;
            });
            document.querySelectorAll('[data-logo-try]').forEach(function (b) {
                const aktif = b === btn;
                b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
                b.textContent = aktif ? 'Sedang dipakai' : 'Coba di halaman ini';
                b.closest('[data-logo-option]').classList.toggle('ring-2', aktif);
                b.closest('[data-logo-option]').classList.toggle('ring-night-900', aktif);
            });
        });
    });
    document.querySelector('[data-logo-option="D"]')?.classList.add('ring-2', 'ring-night-900');

    // Gaya tulisan: condensed miring (sekarang) atau Plus Jakarta Sans (lama)
    const words = Array.from(document.querySelectorAll('[data-logo-word]'));
    words.forEach(w => w.dataset.original = w.className);
    document.querySelectorAll('input[name="logo-word"]').forEach(function (r) {
        r.addEventListener('change', function () {
            words.forEach(function (w) {
                const warna = w.dataset.original.includes('text-white') ? 'text-white' : 'text-night-900';
                w.className = r.value === 'sans'
                    ? 'font-sans font-extrabold tracking-tight block leading-none text-xl ' + warna
                    : w.dataset.original;
            });
        });
    });
})();
</script>
