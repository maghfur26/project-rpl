<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    @php
        $user = Auth::user();
        $isAdmin = $user !== null && $user->role === \App\Enums\Role::Admin;
    @endphp

    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('beranda') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @if ($user === null)
                        <x-nav-link :href="route('beranda')" :active="request()->routeIs('beranda')">
                            {{ __('Beranda') }}
                        </x-nav-link>
                        <x-nav-link :href="route('lapangan.index')" :active="request()->routeIs('lapangan.*')">
                            {{ __('Lapangan') }}
                        </x-nav-link>
                        <x-nav-link :href="route('jadwal.show')" :active="request()->routeIs('jadwal.*')">
                            {{ __('Jadwal') }}
                        </x-nav-link>
                    @elseif ($isAdmin)
                        <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.booking.index')" :active="request()->routeIs('admin.booking.*')">
                            {{ __('Booking') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.pembayaran.index')" :active="request()->routeIs('admin.pembayaran.*')">
                            {{ __('Pembayaran') }}
                        </x-nav-link>
                    @else
                        <x-nav-link :href="route('jadwal.show')" :active="request()->routeIs('jadwal.*')">
                            {{ __('Jadwal') }}
                        </x-nav-link>
                        @if (Route::has('riwayat.index'))
                            <x-nav-link :href="route('riwayat.index')" :active="request()->routeIs('riwayat.*')">
                                {{ __('Riwayat') }}
                            </x-nav-link>
                        @endif
                        @if (Route::has('notifikasi.index'))
                            <x-nav-link :href="route('notifikasi.index')" :active="request()->routeIs('notifikasi.*')">
                                {{ __('Notifikasi') }}
                            </x-nav-link>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Settings / Auth -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                @if ($user === null)
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Masuk') }}
                    </a>
                    <a href="{{ route('register') }}" class="ms-4 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        {{ __('Daftar') }}
                    </a>
                @else
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                                <div>{{ $user->nama }}</div>

                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profil') }}
                            </x-dropdown-link>

                            <!-- Authentication -->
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

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if ($user === null)
                <x-responsive-nav-link :href="route('beranda')" :active="request()->routeIs('beranda')">
                    {{ __('Beranda') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('lapangan.index')" :active="request()->routeIs('lapangan.*')">
                    {{ __('Lapangan') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('jadwal.show')" :active="request()->routeIs('jadwal.*')">
                    {{ __('Jadwal') }}
                </x-responsive-nav-link>
            @elseif ($isAdmin)
                <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                    {{ __('Dashboard') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.booking.index')" :active="request()->routeIs('admin.booking.*')">
                    {{ __('Booking') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.pembayaran.index')" :active="request()->routeIs('admin.pembayaran.*')">
                    {{ __('Pembayaran') }}
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('jadwal.show')" :active="request()->routeIs('jadwal.*')">
                    {{ __('Jadwal') }}
                </x-responsive-nav-link>
                @if (Route::has('riwayat.index'))
                    <x-responsive-nav-link :href="route('riwayat.index')" :active="request()->routeIs('riwayat.*')">
                        {{ __('Riwayat') }}
                    </x-responsive-nav-link>
                @endif
                @if (Route::has('notifikasi.index'))
                    <x-responsive-nav-link :href="route('notifikasi.index')" :active="request()->routeIs('notifikasi.*')">
                        {{ __('Notifikasi') }}
                    </x-responsive-nav-link>
                @endif
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            @if ($user === null)
                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('login')">
                        {{ __('Masuk') }}
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('register')">
                        {{ __('Daftar') }}
                    </x-responsive-nav-link>
                </div>
            @else
                <div class="px-4">
                    <div class="font-medium text-base text-gray-800">{{ $user->nama }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ $user->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">
                        {{ __('Profil') }}
                    </x-responsive-nav-link>

                    <!-- Authentication -->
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
