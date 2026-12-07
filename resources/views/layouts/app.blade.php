<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#062619">
        <meta name="description" content="FutsalBook — booking lapangan futsal online 24 jam. Cek slot kosong, bayar, dan main.">

        <title>{{ isset($title) ? trim($title).' · ' : '' }}FutsalBook</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
        <a href="#konten" class="sr-only z-50 rounded-lg bg-accent px-4 py-2 font-bold text-pitch-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Langsung ke konten</a>

        <div class="flex min-h-screen flex-col">
            @include('layouts.navigation')

            <!-- Page Heading (halaman lama yang masih memakai slot header) -->
            @isset($header)
                <header class="surface-pitch">
                    <div class="pitch-lines opacity-60" aria-hidden="true"></div>
                    <div class="mx-auto max-w-7xl px-4 py-10 text-white sm:px-6 lg:px-8 [&_h2]:text-white [&_p]:text-slate-300">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main id="konten" class="flex-1">
                {{ $slot }}
            </main>

            <footer class="surface-pitch">
                <div class="pitch-lines opacity-40" aria-hidden="true"></div>
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr] lg:px-8">
                    <div>
                        <x-brand-logo tone="light" />
                        <p class="mt-4 max-w-sm text-sm text-slate-300">
                            Booking lapangan futsal online 24 jam. Cek slot kosong, bayar dari mana saja, lalu tinggal datang dan main.
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-accent">Jelajahi</p>
                        <ul class="mt-4 space-y-2 text-sm">
                            <li><a href="{{ route('beranda') }}" class="text-slate-300 transition hover:text-white">Beranda</a></li>
                            <li><a href="{{ route('lapangan.index') }}" class="text-slate-300 transition hover:text-white">Daftar lapangan</a></li>
                            <li><a href="{{ route('jadwal.show') }}" class="text-slate-300 transition hover:text-white">Jadwal &amp; slot kosong</a></li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-accent">Akun</p>
                        <ul class="mt-4 space-y-2 text-sm">
                            @auth
                                <li><a href="{{ route('riwayat.index') }}" class="text-slate-300 transition hover:text-white">Riwayat booking</a></li>
                                <li><a href="{{ route('notifikasi.index') }}" class="text-slate-300 transition hover:text-white">Notifikasi</a></li>
                                <li><a href="{{ route('profile.edit') }}" class="text-slate-300 transition hover:text-white">Profil</a></li>
                            @else
                                <li><a href="{{ route('login') }}" class="text-slate-300 transition hover:text-white">Masuk</a></li>
                                <li><a href="{{ route('register') }}" class="text-slate-300 transition hover:text-white">Daftar akun</a></li>
                            @endauth
                        </ul>
                    </div>
                </div>
                <div class="border-t border-white/10">
                    <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                        <p>&copy; {{ now()->year }} FutsalBook. Main bola, bukan urus jadwal.</p>
                        <p>Konfirmasi pembayaran langsung dengan admin via WhatsApp.</p>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
