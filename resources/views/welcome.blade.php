<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RunFlow — Platform Manajemen Event Lari</title>
    @include('partials.head-assets')
    <style>
        html { scroll-behavior: smooth; }

        /* Garis lane lintasan lari sebagai latar section gelap */
        .lanes {
            background-image: repeating-linear-gradient(180deg, transparent 0 63px, rgba(255,255,255,.07) 63px 65px);
        }

        .lane-panel { display: none; }
        .lane-panel.active { display: block; }
    </style>
</head>
<body class="bg-white text-slate-900 antialiased">

    {{-- Navbar --}}
    <nav class="fixed top-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200" aria-label="Navigasi utama">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <x-runflow-logo size="sm" :href="route('home')" />
            <div class="hidden md:flex items-center gap-8">
                <a href="#cara-kerja" class="text-sm font-medium text-slate-600 hover:text-primary-700 transition-colors">Cara kerja</a>
                <a href="#dua-peran" class="text-sm font-medium text-slate-600 hover:text-primary-700 transition-colors">Client & EO</a>
                <a href="#fitur" class="text-sm font-medium text-slate-600 hover:text-primary-700 transition-colors">Fitur</a>
            </div>
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @auth
                <a href="{{ auth()->user()->role === 'EO' ? route('eo.dashboard') : route('client.dashboard') }}"
                   class="btn-primary">Buka dashboard</a>
                @else
                <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-slate-900 px-2 py-2">Masuk</a>
                <a href="{{ route('register') }}" class="btn-primary whitespace-nowrap">Daftar gratis</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Hero --}}
    <section class="relative overflow-hidden pt-28 pb-16 lg:pt-32 lg:pb-24 bg-night-900">
        {{-- Foto garis start: taruh file di public/images/hero-race.jpg (lebar ±2000px) dan otomatis tampil di belakang hero. --}}
        @if(file_exists(public_path('images/hero-race.jpg')))
            <img src="{{ asset('images/hero-race.jpg') }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-35" aria-hidden="true">
            <div class="absolute inset-0 bg-linear-to-r from-night-900 via-night-900/85 to-night-900/40" aria-hidden="true"></div>
        @endif
        <div class="absolute inset-0 lanes pointer-events-none" aria-hidden="true"></div>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 relative">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                <div class="min-w-0">
                    <h1 class="font-display uppercase font-bold text-white text-[3.25rem] sm:text-7xl lg:text-[5.25rem] leading-[0.92] tracking-tight">
                        Satu dashboard.<br>
                        Satu EO.<br>
                        Satu finish line.
                    </h1>
                    <p class="mt-6 text-white/75 text-base sm:text-lg leading-relaxed max-w-md">
                        Client mengajukan event lari, EO menyiapkan setiap tahapannya, dan keduanya melihat progres yang sama sampai race day.
                    </p>
                    <div class="mt-9 flex flex-col sm:flex-row gap-3">
                        <a href="{{ route('register') }}"
                           class="inline-flex justify-center items-center bg-white text-night-900 hover:bg-primary-50 font-bold text-sm px-7 py-3.5 rounded-xl transition-colors">
                            Ajukan event pertama
                        </a>
                        <a href="{{ route('login') }}"
                           class="inline-flex justify-center items-center border border-white/30 text-white hover:bg-white/10 font-semibold text-sm px-7 py-3.5 rounded-xl transition-colors">
                            Masuk ke akun
                        </a>
                    </div>
                </div>

                {{-- Cuplikan produk + nomor bib hitung mundur --}}
                <div class="relative min-w-0 lg:pl-4">
                    <div class="bg-slate-100 rounded-2xl p-2 shadow-auth-lg">
                        <div class="bg-white rounded-xl overflow-hidden border border-slate-200">
                            <div class="flex items-center gap-2 px-4 py-2.5 border-b border-slate-100 bg-slate-50" aria-hidden="true">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                <span class="ml-3 text-xs text-slate-500 truncate">runflow.app/client/dashboard</span>
                            </div>
                            <div class="p-3 sm:p-4 bg-slate-50">
                                <x-mockups.client-dashboard-preview compact :max-events="2" />
                            </div>
                        </div>
                    </div>
                    <div class="bib absolute -bottom-6 -left-2 sm:-left-6 rotate-[-4deg] shadow-lg" aria-hidden="true">
                        <span class="text-xs font-semibold text-slate-600">Jakarta Corporate Run</span>
                        <span class="num text-5xl font-bold leading-none mt-0.5">D-72</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Cara kerja: urutan nyata dari pengajuan sampai race day --}}
    {{-- Sementara: perbandingan pilihan logo. Hanya tampil di APP_ENV=local, hapus setelah logo dipilih. --}}
    @env('local')
        @include('partials.logo-options')
    @endenv

    <section id="cara-kerja" class="py-20 px-4 sm:px-6">
        <div class="max-w-5xl mx-auto">
            <h2 class="font-display uppercase font-bold text-4xl sm:text-5xl text-slate-900 tracking-tight leading-none mb-12 max-w-xl">
                Dari pengajuan sampai race day
            </h2>

            <ol class="grid grid-cols-1 md:grid-cols-3 gap-10 md:gap-6">
                @foreach([
                    ['Start', 'Client mengajukan', 'Buat event, unggah TOR, tentukan kategori lomba dan kuota peserta. EO langsung menerima notifikasi.'],
                    ['Lap', 'EO menyiapkan', 'EO menyusun tahapan, menandai yang sudah selesai, dan berdiskusi dengan Client di halaman event yang sama.'],
                    ['Finish', 'Race day siap', 'Peserta diimpor dari CSV, demografi terlihat di dashboard, dan semua tahapan selesai sebelum hari-H.'],
                ] as $i => [$marker, $title, $body])
                <li class="border-t-4 {{ $i === 2 ? 'border-accent-500' : 'border-slate-900' }} pt-5">
                    <p class="num text-xl font-bold text-slate-500">{{ $marker }}</p>
                    <h3 class="text-lg font-bold text-slate-900 mt-1 mb-2">{{ $title }}</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">{{ $body }}</p>
                </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Dua peran --}}
    <section id="dua-peran" class="py-20 px-4 sm:px-6 bg-slate-50 border-y border-slate-200">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6 mb-10">
                <h2 class="font-display uppercase font-bold text-4xl sm:text-5xl text-slate-900 tracking-tight leading-none">Satu platform, dua peran</h2>
                <div class="inline-flex bg-white border border-slate-200 rounded-xl p-1 self-start lg:self-auto" role="tablist" aria-label="Pilih peran">
                    <button type="button" role="tab" id="tab-client" aria-controls="panel-client" aria-selected="true" data-lane="client"
                        class="lane-tab px-5 py-2 rounded-lg text-sm font-bold transition-colors bg-slate-900 text-white">
                        Client
                    </button>
                    <button type="button" role="tab" id="tab-eo" aria-controls="panel-eo" aria-selected="false" data-lane="eo"
                        class="lane-tab px-5 py-2 rounded-lg text-sm font-bold transition-colors text-slate-600 hover:text-slate-900">
                        Event Organizer
                    </button>
                </div>
            </div>

            {{-- Panel Client: percakapan dengan EO (berbeda dari cuplikan dashboard di hero) --}}
            <div id="panel-client" class="lane-panel active" role="tabpanel" aria-labelledby="tab-client">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">
                    <div class="min-w-0">
                        <h3 class="text-2xl font-bold text-slate-900 mb-3">Ajukan, pantau, diskusikan</h3>
                        <p class="text-slate-600 leading-relaxed mb-6 max-w-prose">Client mengajukan event dan melihat setiap tahapan bergerak, tanpa perlu menanyakan kabar ke EO lewat grup chat terpisah.</p>
                        <ul class="space-y-3">
                            @foreach(['Buat event dan unggah dokumen TOR', 'Lihat tahapan penyelenggaraan saat EO memperbaruinya', 'Diskusi dengan EO di halaman event', 'Tanya asisten AI tentang data peserta'] as $item)
                            <li class="flex items-start gap-3 text-sm text-slate-700">
                                <svg class="w-5 h-5 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                {{ $item }}
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="min-w-0 bg-white rounded-2xl border border-slate-200 shadow-auth p-5" aria-hidden="true">
                        <p class="text-sm font-bold text-slate-900">Jakarta Corporate Run 2026</p>
                        <p class="text-xs text-slate-500 mb-4">Diskusi dengan EO</p>
                        <div class="space-y-3 text-sm">
                            <div class="max-w-[85%] bg-slate-100 text-slate-800 rounded-2xl rounded-tl-sm px-4 py-2.5">
                                Desain medali finisher sudah final. Race pack mulai diproduksi minggu depan.
                                <p class="text-xs text-slate-500 mt-1">EO, 09.12</p>
                            </div>
                            <div class="max-w-[85%] ml-auto bg-primary-600 text-white rounded-2xl rounded-tr-sm px-4 py-2.5">
                                Siap. Kuota 10K masih bisa ditambah 200 slot?
                                <p class="text-xs text-white/70 mt-1">Anda, 09.20</p>
                            </div>
                            <div class="max-w-[85%] bg-slate-100 text-slate-800 rounded-2xl rounded-tl-sm px-4 py-2.5">
                                Bisa. Tahapan "Registrasi" kami buka lagi sampai 1 Maret.
                                <p class="text-xs text-slate-500 mt-1">EO, 09.31</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Panel EO --}}
            <div id="panel-eo" class="lane-panel" role="tabpanel" aria-labelledby="tab-eo">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">
                    <div class="min-w-0">
                        <h3 class="text-2xl font-bold text-slate-900 mb-3">Susun, kerjakan, tuntaskan</h3>
                        <p class="text-slate-600 leading-relaxed mb-6 max-w-prose">EO meninjau pengajuan dari Client, menyusun tahapan penyelenggaraan, dan mengelola data peserta hingga race day.</p>
                        <ul class="space-y-3">
                            @foreach(['Atur urutan tahapan dengan drag-and-drop', 'Impor peserta dari CSV dan lihat demografinya', 'Kelola event dari banyak Client sekaligus'] as $item)
                            <li class="flex items-start gap-3 text-sm text-slate-700">
                                <svg class="w-5 h-5 text-primary-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                {{ $item }}
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="min-w-0 bg-white rounded-2xl border border-slate-200 shadow-auth p-5" aria-hidden="true">
                        <div class="flex items-baseline justify-between mb-4">
                            <p class="text-sm font-bold text-slate-900">Tahapan, Jakarta Corporate Run</p>
                            <p class="text-xs text-slate-600 tabular-nums">3 dari 5 selesai</p>
                        </div>
                        <ol class="space-y-2">
                            @foreach([['TOR & kontrak', true], ['Registrasi dibuka', true], ['Desain medali', true], ['Produksi race pack', false], ['Briefing marshal', false]] as $n => [$step, $done])
                            <li class="flex items-center gap-3 p-2.5 rounded-lg border {{ $done ? 'bg-white border-slate-200' : 'bg-slate-50 border-dashed border-slate-300' }}">
                                <span class="num w-6 text-center text-lg font-bold {{ $done ? 'text-slate-900' : 'text-slate-500' }}">{{ $n + 1 }}</span>
                                <span class="text-sm flex-1 {{ $done ? 'text-slate-900 font-medium' : 'text-slate-500' }}">{{ $step }}</span>
                                @if($done)
                                <svg class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Fitur --}}
    <section id="fitur" class="py-20 px-4 sm:px-6">
        <div class="max-w-5xl mx-auto">
            <h2 class="font-display uppercase font-bold text-4xl sm:text-5xl text-slate-900 tracking-tight leading-none mb-12">Yang ada di dalam RunFlow</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-12 gap-y-10">
                @foreach([
                    ['Manajemen event', 'Buat event, unggah TOR, tentukan kategori lomba dan kuota. Semua informasi event ada di satu halaman.'],
                    ['Data peserta', 'Impor peserta dari CSV, lihat demografi gender dan usia, lalu saring per kategori lomba.'],
                    ['Tahapan penyelenggaraan', 'Pantau setiap tahapan dari TOR sampai race day. Urutannya bisa diatur sesuai kebutuhan event.'],
                    ['Diskusi per event', 'Client dan EO berdiskusi langsung di halaman event, lengkap dengan lampiran.'],
                    ['Dashboard peserta', 'Grafik gender dan usia peserta dari data registrasi, dalam satu tampilan.'],
                    ['Asisten AI', 'Tanyakan tren pendaftaran, demografi, atau rekomendasi promosi berdasarkan data event Anda.'],
                ] as [$title, $body])
                <article class="border-t border-slate-200 pt-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-2">{{ $title }}</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">{{ $body }}</p>
                </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Ajakan --}}
    <section class="px-4 sm:px-6 pb-16">
        <div class="relative overflow-hidden max-w-5xl mx-auto rounded-2xl bg-night-900 px-8 py-12 sm:px-12 sm:py-14 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-8">
            <div class="absolute inset-0 lanes pointer-events-none" aria-hidden="true"></div>
            <div class="relative">
                <h2 class="font-display uppercase font-bold text-3xl sm:text-4xl text-white tracking-tight leading-none">Event berikutnya dimulai di sini</h2>
                <p class="text-white/75 text-sm mt-3 max-w-md">Daftar sebagai Client dan ajukan event lari pertama Anda. Gratis.</p>
            </div>
            <a href="{{ route('register') }}"
               class="relative inline-flex justify-center items-center shrink-0 bg-white text-night-900 hover:bg-primary-50 font-bold text-sm px-8 py-3.5 rounded-xl transition-colors">
                Daftar gratis
            </a>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="py-10 bg-night-900">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <x-runflow-logo size="sm" variant="light" :href="route('home')" />
            <div class="flex items-center gap-6 text-sm text-white/70">
                <a href="{{ route('login') }}" class="hover:text-white transition-colors">Masuk</a>
                <a href="{{ route('register') }}" class="hover:text-white transition-colors">Daftar</a>
                <span>&copy; {{ date('Y') }} RunFlow</span>
            </div>
        </div>
    </footer>

    <script>
        document.querySelectorAll('.lane-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                const lane = tab.dataset.lane;
                document.querySelectorAll('.lane-tab').forEach(t => {
                    const active = t.dataset.lane === lane;
                    t.setAttribute('aria-selected', active);
                    t.classList.toggle('bg-slate-900', active);
                    t.classList.toggle('text-white', active);
                    t.classList.toggle('text-slate-600', !active);
                });
                document.querySelectorAll('.lane-panel').forEach(p => p.classList.remove('active'));
                document.getElementById('panel-' + lane).classList.add('active');
            });
        });
    </script>
</body>
</html>
