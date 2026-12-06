<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RunFlow') — RunFlow</title>
    @include('partials.head-assets')
    @stack('head')
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen antialiased">

<x-app-navbar />


{{-- Main content --}}
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Pesan status: satu gaya untuk semua (garis kiri + ikon + teks) --}}
    @if(session('success') || session('error') || session('import_errors') || $errors->any())
    <div class="space-y-3 mb-6" role="status" aria-live="polite">
        @if(session('success'))
            <div class="flex items-start gap-3 bg-white border border-slate-200 border-l-4 border-l-teal-600 rounded-xl px-4 py-3 text-sm text-slate-800">
                <svg class="w-5 h-5 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                <p>{{ session('success') }}</p>
            </div>
        @endif

        @if(session('error'))
            <div class="flex items-start gap-3 bg-white border border-slate-200 border-l-4 border-l-red-600 rounded-xl px-4 py-3 text-sm text-slate-800" role="alert">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                <p>{{ session('error') }}</p>
            </div>
        @endif

        @if(session('import_errors') && count(session('import_errors')) > 0)
            <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl px-4 py-3 text-sm text-slate-800">
                <p class="font-semibold mb-2">{{ count(session('import_errors')) }} baris CSV dilewati. Perbaiki baris berikut lalu unggah ulang:</p>
                <ul class="list-disc pl-5 space-y-1 max-h-40 overflow-y-auto text-slate-700">
                    @foreach(session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-white border border-slate-200 border-l-4 border-l-red-600 rounded-xl px-4 py-3 text-sm text-slate-800" role="alert">
                <p class="font-semibold mb-1">Periksa kembali isian berikut:</p>
                <ul class="list-disc pl-5 space-y-1 text-slate-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
    @endif

    @yield('content')
</main>

{{-- Dialog konfirmasi bersama. Pakai: <form data-confirm="Pesan" data-confirm-label="Hapus"> atau await rfConfirm('Pesan') --}}
<dialog id="rf-confirm" class="rounded-2xl p-0 w-[min(92vw,26rem)] shadow-2xl backdrop:bg-night-900/50" aria-labelledby="rf-confirm-msg">
    <form method="dialog" class="p-6">
        <p id="rf-confirm-msg" class="text-base font-semibold text-slate-900 leading-snug"></p>
        <p id="rf-confirm-detail" class="text-sm text-slate-600 mt-2 hidden"></p>
        <div class="mt-6 flex justify-end gap-2">
            <button value="cancel" class="btn-secondary">Batal</button>
            <button value="ok" id="rf-confirm-ok" class="btn-danger">Ya, lanjutkan</button>
        </div>
    </form>
</dialog>
<script>
    window.rfConfirm = function (message, opts = {}) {
        const dlg = document.getElementById('rf-confirm');
        const ok = document.getElementById('rf-confirm-ok');
        const detail = document.getElementById('rf-confirm-detail');
        document.getElementById('rf-confirm-msg').textContent = message;
        detail.textContent = opts.detail || '';
        detail.classList.toggle('hidden', !opts.detail);
        ok.textContent = opts.label || 'Ya, lanjutkan';
        ok.className = opts.danger === false ? 'btn-primary' : 'btn-danger';
        dlg.returnValue = '';
        dlg.showModal();
        ok.focus();
        return new Promise(resolve => dlg.addEventListener('close', () => resolve(dlg.returnValue === 'ok'), { once: true }));
    };
    document.addEventListener('submit', async function (e) {
        const form = e.target;
        if (!form.dataset || !form.dataset.confirm || form.dataset.confirmed === '1') return;
        e.preventDefault();
        const yes = await rfConfirm(form.dataset.confirm, {
            label: form.dataset.confirmLabel,
            detail: form.dataset.confirmDetail,
            danger: form.dataset.confirmDanger !== 'false',
        });
        if (yes) { form.dataset.confirmed = '1'; (e.submitter && form.requestSubmit) ? form.requestSubmit(e.submitter) : form.submit(); }
    }, true);

    // Umpan balik saat form dikirim: tombol dinonaktifkan dan labelnya berganti,
    // supaya pengguna tahu prosesnya berjalan dan tidak mengklik dua kali.
    // Form yang dikirim lewat fetch (chat dsb.) sudah memanggil preventDefault, jadi dilewati.
    // Matikan per form dengan data-no-busy; ganti labelnya dengan data-busy-label.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (e.defaultPrevented || form.method === 'dialog' || 'noBusy' in form.dataset) return;
        const btn = e.submitter || form.querySelector('[type="submit"]');
        if (!btn || btn.dataset.busy) return;
        const label = form.dataset.busyLabel || (form.method.toLowerCase() === 'get' ? 'Memuat…' : 'Menyimpan…');
        btn.dataset.busy = '1';
        btn.dataset.originalHtml = btn.innerHTML;
        // Ditunda satu tick supaya nilai tombol submitter tetap ikut terkirim.
        setTimeout(() => {
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            btn.innerHTML = '<svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>' + label;
        }, 0);
    });
    /**
     * Polling yang hemat: cepat (3 dtk) selama ada aktivitas, melambat bertahap
     * sampai 20 dtk saat sepi, dan berhenti total ketika tab tidak terlihat.
     * `task` harus mengembalikan true kalau ada data baru. Panggil `.kick()` setelah
     * pengguna mengirim sesuatu supaya balasan cepat terlihat.
     */
    window.rfPoller = function (task, { min = 3000, max = 20000, factor = 1.6 } = {}) {
        let delay = min, timer = null, running = false;
        const schedule = () => {
            clearTimeout(timer);
            if (document.visibilityState === 'hidden') return;
            timer = setTimeout(tick, delay);
        };
        const tick = async () => {
            if (running) return;
            running = true;
            let changed = false;
            try { changed = await task(); } catch (_) {}
            running = false;
            delay = changed ? min : Math.min(max, Math.round(delay * factor));
            schedule();
        };
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') { delay = min; tick(); }
            else clearTimeout(timer);
        });
        schedule();
        return { kick() { delay = min; clearTimeout(timer); tick(); } };
    };

    /**
     * Tab sederhana yang aksesibel. Markup:
     * <div data-tabs data-tabs-default="a"> <div role="tablist"> <button role="tab" data-tab="a" aria-controls="panel-a">…
     * <div role="tabpanel" id="panel-a">…
     * Tab aktif disimpan di hash URL (#a) supaya tetap terbuka saat halaman dimuat ulang.
     */
    document.querySelectorAll('[data-tabs]').forEach(function (root) {
        const tabs = [...root.querySelectorAll('[role="tab"]')];
        if (!tabs.length) return;
        const select = (name, focus = false, updateHash = true) => {
            const target = tabs.find(t => t.dataset.tab === name) || tabs[0];
            tabs.forEach(t => {
                const on = t === target;
                t.setAttribute('aria-selected', on ? 'true' : 'false');
                t.tabIndex = on ? 0 : -1;
                document.getElementById(t.getAttribute('aria-controls'))?.toggleAttribute('hidden', !on);
            });
            if (focus) target.focus();
            if (updateHash) history.replaceState(null, '', '#' + target.dataset.tab);
            // Grafik Chart.js di panel yang tadinya tersembunyi perlu diukur ulang.
            window.dispatchEvent(new Event('resize'));
        };
        tabs.forEach((t, i) => {
            t.addEventListener('click', () => select(t.dataset.tab));
            t.addEventListener('keydown', e => {
                const k = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
                if (k) { e.preventDefault(); select(tabs[(i + k + tabs.length) % tabs.length].dataset.tab, true); }
                if (e.key === 'Home') { e.preventDefault(); select(tabs[0].dataset.tab, true); }
                if (e.key === 'End') { e.preventDefault(); select(tabs[tabs.length - 1].dataset.tab, true); }
            });
        });
        const fromHash = location.hash.slice(1);
        const initial = tabs.some(t => t.dataset.tab === fromHash) ? fromHash : root.dataset.tabsDefault;
        select(initial, false, false);
    });

    // Kembali lewat tombol Back browser: pulihkan tombol yang tadi dinonaktifkan.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-busy]').forEach(btn => {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            btn.innerHTML = btn.dataset.originalHtml;
            delete btn.dataset.busy;
        });
    });
</script>

@stack('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
</body>
</html>
