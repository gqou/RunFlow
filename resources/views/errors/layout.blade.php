<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title') — RunFlow</title>
    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 flex flex-col">
    <header class="bg-night-900">
        <div class="max-w-5xl mx-auto px-6 h-16 flex items-center">
            <a href="{{ url('/') }}" aria-label="RunFlow, ke beranda"><x-runflow-logo variant="light" /></a>
        </div>
    </header>
    <main class="flex-1 flex items-center">
        <div class="max-w-5xl mx-auto px-6 py-16 w-full grid grid-cols-1 md:grid-cols-[auto_1fr] gap-10 items-center">
            {{-- Kode error ditampilkan sebagai nomor dada pelari --}}
            <div class="bib w-48 h-40 mx-auto md:mx-0" aria-hidden="true">
                <span class="num text-7xl font-bold leading-none">@yield('code')</span>
                <span class="text-xs font-semibold text-slate-600 mt-2">RunFlow</span>
            </div>
            <div class="text-center md:text-left">
                <h1 class="font-display text-4xl sm:text-5xl font-bold leading-none">@yield('heading')</h1>
                <p class="text-slate-700 mt-4 max-w-prose">@yield('message')</p>
                <div class="mt-8 flex flex-wrap gap-3 justify-center md:justify-start">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-primary">Ke dashboard</a>
                        @else
                            <a href="{{ url('/') }}" class="btn-primary">Ke beranda</a>
                        @endauth
                        <button type="button" onclick="history.back()" class="btn-secondary">Kembali ke halaman sebelumnya</button>
                    @endif
                </div>
            </div>
        </div>
    </main>
</body>
</html>
