<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk') — RunFlow</title>
    @include('partials.head-assets')
    <style>
        .auth-dot-grid {
            background-image: radial-gradient(circle, #cbd5e1 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .auth-grid {
            background-image:
                linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
            background-size: 56px 56px;
        }

        .auth-noise {
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.035'/%3E%3C/svg%3E");
        }

        @keyframes dash-flow { to { stroke-dashoffset: -48; } }
        .track-dash { stroke-dasharray: 6 14; animation: dash-flow 2s linear infinite; }

        @keyframes fade-up {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-up { animation: fade-up .6s ease-out both; }
        .fade-up-1 { animation-delay: .05s; }
        .fade-up-2 { animation-delay: .12s; }

        .auth-input:focus-within {
            border-color: #8f9fc4;
            box-shadow: 0 0 0 3px rgba(52,82,143,.15);
        }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">

<div class="min-h-screen flex">
    {{-- Brand panel — minimal --}}
    <aside class="hidden lg:flex lg:w-[42%] xl:w-[40%] relative overflow-hidden flex-col justify-between p-10 xl:p-14 text-white"
           style="background: linear-gradient(165deg, #0e1b3d 0%, #16285a 100%);">

        <div class="absolute inset-0 auth-grid pointer-events-none"></div>
        <div class="absolute inset-0 auth-noise pointer-events-none"></div>

        <svg class="absolute inset-0 w-full h-full opacity-[0.07] pointer-events-none" preserveAspectRatio="none" viewBox="0 0 500 900" fill="none">
            <path class="track-dash" d="M-30 200 C120 150 200 230 280 190 S460 240 530 210" stroke="white" stroke-width="2"/>
            <path class="track-dash" style="animation-delay:-0.8s" d="M-30 450 C140 400 240 490 320 450 S480 500 530 470" stroke="white" stroke-width="2"/>
        </svg>

        <div class="relative z-10 fade-up">
            <x-runflow-logo size="lg" variant="light" subtitle="Event Management" :href="route('home')" />
        </div>

        <div class="relative z-10 flex-1 flex flex-col justify-center py-12 fade-up fade-up-1">
            <h1 class="font-display text-[2.75rem] xl:text-[3.25rem] font-bold uppercase leading-[0.95] tracking-tight">
                @yield('hero_title')
            </h1>
            <p class="mt-4 text-white/60 text-[15px] leading-relaxed max-w-sm">
                @yield('hero_subtitle')
            </p>

            <ul class="mt-10 space-y-3.5">
                <li class="flex items-center gap-3 text-sm text-white/70">
                    <span class="w-5 h-5 rounded-full bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-3 h-3 text-track-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    Kelola event & peserta dari satu dashboard
                </li>
                <li class="flex items-center gap-3 text-sm text-white/70">
                    <span class="w-5 h-5 rounded-full bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-3 h-3 text-track-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    Pantau progress penyelenggaraan real-time
                </li>
                <li class="flex items-center gap-3 text-sm text-white/70">
                    <span class="w-5 h-5 rounded-full bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-3 h-3 text-track-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    Komunikasi langsung Client & EO
                </li>
            </ul>
        </div>

        <div class="relative z-10 fade-up fade-up-2">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm text-white/50 hover:text-white/80 transition-colors group">
                Pelajari lebih lanjut tentang RunFlow
                <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
            </a>
        </div>
    </aside>

    {{-- Form panel --}}
    <main class="flex-1 flex flex-col min-h-screen relative">
        <div class="absolute inset-0 auth-dot-grid opacity-40 pointer-events-none"></div>

        {{-- Mobile header --}}
        <div class="lg:hidden relative z-10 px-6 py-4 border-b border-slate-200/80 bg-white/80 backdrop-blur-md">
            <x-runflow-logo size="sm" :href="route('home')" />
        </div>

        <div class="flex-1 flex items-center justify-center p-6 sm:p-10 lg:p-12 relative z-10">
            <div class="w-full @yield('form_width', 'max-w-[420px]') fade-up fade-up-2">
                <div class="bg-white rounded-2xl shadow-auth-lg border border-slate-200/80 p-7 sm:p-8 @yield('card_extra', '')">
                    @yield('content')
                </div>

                <p class="mt-6 text-center text-xs text-slate-500">
                    &copy; {{ date('Y') }} RunFlow, platform manajemen event lari Indonesia
                </p>
            </div>
        </div>
    </main>
</div>

@stack('scripts')
</body>
</html>
