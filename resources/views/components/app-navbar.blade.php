@php
    $user = auth()->user();
    $isClient = $user->isClient();

    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->join('') ?: 'RF';

    if ($isClient) {
        $subtitle = 'Portal Client';
        $avatarClass = 'bg-primary-500 text-white';
        $roleBadgeClass = 'bg-white/10 text-white/80 ring-white/15';
        $roleLabel = 'Client';

        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => route('client.dashboard'),
                'active' => request()->routeIs('client.dashboard', 'client.events.*'),
                'icon' => 'dashboard',
            ],
            [
                'label' => 'Notifikasi',
                'route' => route('client.notifications.index'),
                'active' => request()->routeIs('client.notifications.*'),
                'icon' => 'bell',
                'badge' => $notificationCount,
            ],
            [
                'label' => 'Pesan',
                'route' => route('client.messages.index'),
                'active' => request()->routeIs('client.messages.*'),
                'icon' => 'messages',
                'badge' => $unreadCount,
            ],
        ];

        $cta = [
            'label' => 'Ajukan event',
            'route' => route('client.events.create'),
            'icon' => 'plus',
        ];
    } else {
        $subtitle = 'Konsol EO';
        $avatarClass = 'bg-accent-500 text-white';
        $roleBadgeClass = 'bg-accent-500/15 text-accent-200 ring-accent-500/30';
        $roleLabel = 'Event Organizer';

        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => route('eo.dashboard'),
                'active' => request()->routeIs('eo.dashboard', 'eo.manage-events', 'eo.events.show', 'eo.events.update-status', 'eo.events.progress.*', 'eo.progress.*', 'eo.events.approve', 'eo.events.reject', 'eo.events.unreject'),
                'icon' => 'dashboard',
            ],
            [
                'label' => 'Data peserta',
                'route' => route('eo.data-peserta'),
                'active' => request()->routeIs('eo.data-peserta', 'eo.events.upload-csv', 'eo.events.upload-csv.store', 'eo.events.peserta', 'eo.events.peserta-template'),
                'icon' => 'users',
            ],
            [
                'label' => 'Notifikasi',
                'route' => route('eo.notifications.index'),
                'active' => request()->routeIs('eo.notifications.*'),
                'icon' => 'bell',
                'badge' => $notificationCount,
            ],
            [
                'label' => 'Pesan',
                'route' => route('eo.messages.index'),
                'active' => request()->routeIs('eo.messages.*'),
                'icon' => 'messages',
                'badge' => $unreadCount,
            ],
            [
                'label' => 'Pengguna',
                'route' => route('eo.users.index'),
                'active' => request()->routeIs('eo.users.*'),
                'icon' => 'user-group',
            ],
        ];

        $cta = null;
    }
@endphp

<nav
    x-data="{ mobileOpen: false, userOpen: false }"
    x-effect="document.body.classList.toggle('overflow-hidden', mobileOpen)"
    @keydown.escape.window="mobileOpen = false; userOpen = false"
    class="sticky top-0 z-50 bg-night-900 text-white"
    aria-label="Navigasi utama"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center gap-4">
            {{-- Brand --}}
            <div class="flex items-center gap-3 min-w-0">
                <x-runflow-logo
                    size="sm"
                    variant="light"
                    :href="route('home')"
                    :subtitle="$subtitle"
                    hide-subtitle-on-mobile
                    class="min-w-0"
                />
                <span class="hidden lg:inline-flex items-center text-xs font-semibold {{ $roleBadgeClass }} ring-1 rounded-md px-2 py-0.5 shrink-0">
                    {{ $roleLabel }}
                </span>
            </div>

            {{-- Desktop nav --}}
            <div class="hidden md:flex items-center gap-1 flex-1 justify-center max-w-2xl">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['route'] }}"
                        class="nav-link {{ $item['active'] ? 'active' : '' }} inline-flex items-center gap-1.5"
                        @if ($item['active']) aria-current="page" @endif
                    >
                        @include('components.partials.nav-icon', ['name' => $item['icon']])
                        <span>{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 bg-accent-500 text-white text-xs font-bold rounded-full leading-none tabular-nums">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Right actions --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @if ($cta)
                    <a
                        href="{{ $cta['route'] }}"
                        class="hidden lg:inline-flex items-center gap-1.5 bg-white hover:bg-primary-50 text-night-900 font-bold text-sm px-3.5 py-2 rounded-xl transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        {{ $cta['label'] }}
                    </a>
                @endif

                {{-- Mobile: quick messages link --}}
                @php
                    $messagesItem = collect($navItems)->firstWhere('icon', 'messages');
                @endphp
                @if ($messagesItem)
                    <a
                        href="{{ $messagesItem['route'] }}"
                        class="md:hidden relative inline-flex items-center justify-center w-10 h-10 rounded-xl text-white/80 hover:text-white hover:bg-white/10 transition"
                        aria-label="Pesan{{ $unreadCount > 0 ? ' (' . $unreadCount . ' belum dibaca)' : '' }}"
                    >
                        @include('components.partials.nav-icon', ['name' => 'messages'])
                        @if ($unreadCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 bg-accent-500 text-white text-xs font-bold rounded-full leading-none">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </a>
                @endif

                {{-- User menu --}}
                <div class="relative" @click.outside="userOpen = false">
                    <button
                        type="button"
                        @click="userOpen = !userOpen; mobileOpen = false"
                        class="flex items-center gap-2 rounded-xl py-1.5 pl-1.5 pr-2.5 hover:bg-white/10 transition"
                        :aria-expanded="userOpen"
                        aria-haspopup="true"
                        aria-controls="user-menu"
                    >
                        <span class="w-8 h-8 rounded-lg {{ $avatarClass }} flex items-center justify-center text-xs font-bold shrink-0">
                            {{ $initials }}
                        </span>
                        <span class="hidden sm:block text-sm font-semibold text-white max-w-[8rem] truncate">{{ $user->name }}</span>
                        <svg class="hidden sm:block w-4 h-4 text-white/60 transition" :class="userOpen && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div
                        id="user-menu"
                        x-show="userOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                        class="absolute right-0 mt-2 w-60 bg-white text-slate-900 rounded-2xl shadow-lg border border-slate-200 py-2 z-50"
                        role="menu"
                    >
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-sm font-bold text-slate-900 truncate">{{ $user->name }}</p>
                            <p class="text-xs text-slate-500 truncate mt-0.5">{{ $user->email }}</p>
                            <span class="inline-flex mt-2 text-xs font-semibold text-slate-700 bg-slate-100 rounded-md px-2 py-0.5">
                                {{ $roleLabel }}
                            </span>
                        </div>
                        <a href="{{ route('profile.edit') }}" role="menuitem"
                           class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 font-medium transition flex items-center gap-2 {{ request()->routeIs('profile.*') ? 'bg-slate-50 text-slate-900' : '' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            Profil dan password
                        </a>
                        <form method="POST" action="{{ route('logout') }}" role="none">
                            @csrf
                            <button
                                type="submit"
                                class="w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 font-medium transition flex items-center gap-2"
                                role="menuitem"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Mobile menu toggle --}}
                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen; userOpen = false"
                    class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl text-white/80 hover:bg-white/10 transition"
                    :aria-expanded="mobileOpen"
                    aria-controls="mobile-menu"
                    aria-label="Buka menu navigasi"
                >
                    <svg x-show="!mobileOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile menu panel --}}
    <div
        id="mobile-menu"
        x-show="mobileOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="md:hidden border-t border-white/10 bg-night-900"
    >
        <div class="max-w-7xl mx-auto px-4 py-3 space-y-1">
            @foreach ($navItems as $item)
                <a
                    href="{{ $item['route'] }}"
                    @click="mobileOpen = false"
                    class="nav-link-mobile {{ $item['active'] ? 'active' : '' }} flex items-center gap-3"
                    @if ($item['active']) aria-current="page" @endif
                >
                    @include('components.partials.nav-icon', ['name' => $item['icon']])
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))
                        <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 bg-accent-500 text-white text-xs font-bold rounded-full leading-none">
                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                        </span>
                    @endif
                </a>
            @endforeach

            <a href="{{ route('profile.edit') }}" @click="mobileOpen = false"
               class="nav-link-mobile {{ request()->routeIs('profile.*') ? 'active' : '' }} flex items-center gap-3"
               @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span class="flex-1">Profil dan password</span>
            </a>

            @if ($cta)
                <a
                    href="{{ $cta['route'] }}"
                    @click="mobileOpen = false"
                    class="mt-2 flex items-center justify-center gap-2 bg-white hover:bg-primary-50 text-night-900 font-bold text-sm px-4 py-2.5 rounded-xl transition w-full"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    {{ $cta['label'] }}
                </a>
            @endif
        </div>
    </div>
</nav>
