<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-white/10 bg-pitch-950/90 text-white backdrop-blur-md">
    @php
        $user = Auth::user();
        $isAdmin = $user !== null && $user->role === \App\Enums\Role::Admin;
        $belumDibaca = $user !== null && ! $isAdmin
            ? $user->inAppNotifications()->where('dibaca', false)->count()
            : 0;

        // Menu publik dipakai tamu & pelanggan; pelanggan mendapat tambahan menu akun.
        $menuPublik = [
            ['route' => 'beranda', 'aktif' => 'beranda', 'label' => __('Beranda')],
            ['route' => 'lapangan.index', 'aktif' => 'lapangan.*', 'label' => __('Lapangan')],
            ['route' => 'jadwal.show', 'aktif' => 'jadwal.*', 'label' => __('Jadwal')],
        ];
    @endphp

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4 lg:h-[72px]">
            <div class="flex items-center gap-2">
                <x-brand-logo tone="light" />

                <div class="hidden items-center gap-1 md:ms-8 md:flex">
                    @if ($isAdmin)
                        <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">{{ __('Dashboard') }}</x-nav-link>
                        <x-nav-link :href="route('admin.booking.index')" :active="request()->routeIs('admin.booking.*')">{{ __('Booking') }}</x-nav-link>
                        <x-nav-link :href="route('admin.pembayaran.index')" :active="request()->routeIs('admin.pembayaran.*')">{{ __('Pembayaran') }}</x-nav-link>
                    @else
                        @foreach ($menuPublik as $menu)
                            <x-nav-link :href="route($menu['route'])" :active="request()->routeIs($menu['aktif'])">{{ $menu['label'] }}</x-nav-link>
                        @endforeach
                        @if ($user !== null)
                            <x-nav-link :href="route('riwayat.index')" :active="request()->routeIs('riwayat.*', 'pembayaran.*', 'booking.*')">{{ __('Riwayat') }}</x-nav-link>
                        @endif
                    @endif
                </div>
            </div>

            <div class="hidden items-center gap-2 md:flex">
                @if ($user === null)
                    <a href="{{ route('login') }}" class="rounded-xl px-4 py-2 text-sm font-bold text-slate-200 transition hover:bg-white/5 hover:text-white">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="btn-lime px-4 py-2">{{ __('Daftar gratis') }}</a>
                @else
                    @unless ($isAdmin)
                        <a href="{{ route('notifikasi.index') }}" class="relative grid h-10 w-10 place-items-center rounded-xl text-slate-300 transition hover:bg-white/5 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-accent {{ request()->routeIs('notifikasi.*') ? 'bg-white/10 text-accent' : '' }}" aria-label="Notifikasi{{ $belumDibaca ? ', '.$belumDibaca.' belum dibaca' : '' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></svg>
                            @if ($belumDibaca)
                                <span class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-accent px-1 text-[10px] font-extrabold text-pitch-950 ring-2 ring-pitch-950">{{ $belumDibaca > 9 ? '9+' : $belumDibaca }}</span>
                            @endif
                        </a>
                    @endunless

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/5 py-1.5 pe-3 ps-1.5 text-sm font-semibold text-white transition duration-200 hover:border-white/25 hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent">
                                <span class="grid h-7 w-7 place-items-center rounded-lg bg-accent text-xs font-extrabold text-pitch-950">
                                    {{ mb_strtoupper(mb_substr($user->nama ?? 'U', 0, 1)) }}
                                </span>
                                <span class="max-w-[10rem] truncate">{{ $user->nama }}</span>
                                <svg class="h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-bold text-slate-900">{{ $user->nama }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                            </div>
                            <x-dropdown-link :href="route('profile.edit')">{{ __('Profil') }}</x-dropdown-link>
                            @unless ($isAdmin)
                                <x-dropdown-link :href="route('riwayat.index')">{{ __('Riwayat booking') }}</x-dropdown-link>
                            @endunless

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault();
                                                    this.closest('form').submit();">
                                    {{ __('Keluar') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @endif
            </div>

            <div class="-me-2 flex items-center gap-1 md:hidden">
                @if ($user !== null && ! $isAdmin)
                    <a href="{{ route('notifikasi.index') }}" class="relative grid h-10 w-10 place-items-center rounded-xl text-slate-300" aria-label="Notifikasi{{ $belumDibaca ? ', '.$belumDibaca.' belum dibaca' : '' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></svg>
                        @if ($belumDibaca)
                            <span class="absolute right-0.5 top-0.5 h-2.5 w-2.5 rounded-full bg-accent ring-2 ring-pitch-950"></span>
                        @endif
                    </a>
                @endif
                <button @click="open = ! open" class="grid h-10 w-10 place-items-center rounded-xl border border-white/10 bg-white/5 text-white transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent" :aria-expanded="open.toString()" aria-label="Buka menu">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div x-show="open" x-cloak x-transition.opacity class="border-t border-white/10 bg-pitch-950 md:hidden">
        <div class="space-y-1 px-4 pb-3 pt-3">
            @if ($isAdmin)
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">{{ __('Dashboard') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.booking.index')" :active="request()->routeIs('admin.booking.*')">{{ __('Booking') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.pembayaran.index')" :active="request()->routeIs('admin.pembayaran.*')">{{ __('Pembayaran') }}</x-responsive-nav-link>
            @else
                @foreach ($menuPublik as $menu)
                    <x-responsive-nav-link :href="route($menu['route'])" :active="request()->routeIs($menu['aktif'])">{{ $menu['label'] }}</x-responsive-nav-link>
                @endforeach
                @if ($user !== null)
                    <x-responsive-nav-link :href="route('riwayat.index')" :active="request()->routeIs('riwayat.*', 'pembayaran.*', 'booking.*')">{{ __('Riwayat') }}</x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('notifikasi.index')" :active="request()->routeIs('notifikasi.*')">
                        {{ __('Notifikasi') }}
                        @if ($belumDibaca)
                            <span class="rounded-full bg-accent px-2 py-0.5 text-xs font-extrabold text-pitch-950">{{ $belumDibaca }}</span>
                        @endif
                    </x-responsive-nav-link>
                @endif
            @endif
        </div>

        <div class="border-t border-white/10 px-4 pb-5 pt-4">
            @if ($user === null)
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('login') }}" class="btn-outline-light">{{ __('Masuk') }}</a>
                    <a href="{{ route('register') }}" class="btn-lime">{{ __('Daftar') }}</a>
                </div>
            @else
                <div class="flex items-center gap-3 px-2 py-2">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-accent font-extrabold text-pitch-950">
                        {{ mb_strtoupper(mb_substr($user->nama ?? 'U', 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="truncate font-bold text-white">{{ $user->nama }}</div>
                        <div class="truncate text-sm text-slate-400">{{ $user->email }}</div>
                    </div>
                </div>

                <div class="mt-2 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">{{ __('Profil') }}</x-responsive-nav-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault();
                                            this.closest('form').submit();">
                            {{ __('Keluar') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            @endif
        </div>
    </div>
</nav>
