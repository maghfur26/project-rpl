<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">{{ now()->translatedFormat('l, d F Y') }}</p>
                <h2 class="mt-1 font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">
                    Halo, {{ Auth::user()->nama ?? 'Admin' }}
                </h2>
                <p class="mt-2 text-slate-600">Ringkasan operasional FutsalBook hari ini.</p>
            </div>

            <a href="{{ route('admin.pembayaran.index') }}" class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ __('Verifikasi Pembayaran') }}
                @if ($stats['verifikasi'] > 0)
                    <span class="grid h-5 min-w-[1.25rem] place-items-center rounded-full bg-white/25 px-1 text-xs">{{ $stats['verifikasi'] }}</span>
                @endif
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Total Booking</p>
                        <p class="stat-value mt-1">{{ number_format($stats['booking'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-xs text-slate-400">Seluruh booking tercatat</p>
            </div>

            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Menunggu Verifikasi</p>
                        <p class="stat-value mt-1 text-amber-600">{{ number_format($stats['verifikasi'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <a href="{{ route('admin.pembayaran.index') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-amber-700 hover:text-amber-800">
                    Perlu ditindaklanjuti
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>

            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Booking Dikonfirmasi</p>
                        <p class="stat-value mt-1 text-emerald-600">{{ number_format($stats['dikonfirmasi'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-xs text-slate-400">Siap dimainkan</p>
            </div>

            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Lapangan Aktif</p>
                        <p class="stat-value mt-1 text-sky-600">{{ number_format($stats['lapangan'], 0, ',', '.') }}</p>
                    </div>
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-sky-50 text-sky-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                        </svg>
                    </span>
                </div>
                <a href="{{ route('admin.lapangan.index') }}" class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-sky-700 hover:text-sky-800">
                    Kelola lapangan
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_340px]">
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-5 py-4">
                    <h3 class="font-display text-2xl tracking-wide text-slate-900">Booking Terbaru</h3>
                    <a href="{{ route('admin.booking.index') }}" class="link text-sm">Lihat semua</a>
                </div>

                <ul class="divide-y divide-slate-100">
                    @forelse ($recentBookings as $booking)
                        <li class="flex items-center justify-between gap-4 px-5 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 font-display text-base text-brand-700">
                                    {{ mb_substr($booking->user?->nama ?? 'U', 0, 1) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $booking->kode_booking }}</p>
                                    <p class="mt-0.5 truncate text-sm text-slate-600">
                                        {{ $booking->user?->nama ?? '—' }} &middot; {{ $booking->field?->nama ?? '—' }}
                                    </p>
                                </div>
                            </div>
                            <x-status-badge :status="$booking->status" />
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-slate-500">Belum ada booking.</li>
                    @endforelse
                </ul>
            </div>

            <div class="space-y-6">
                <div class="card overflow-hidden border-0 bg-gradient-to-br from-slate-900 via-slate-900 to-brand-900 p-6 text-white">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-300">Total Pendapatan (Lunas)</p>
                        <svg class="h-5 w-5 text-white/40" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                        </svg>
                    </div>
                    <p class="mt-2 font-display text-4xl tracking-wide">Rp{{ number_format($stats['pendapatan'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-400">Akumulasi dari pembayaran berstatus lunas.</p>
                </div>

                <div class="card p-6">
                    <h3 class="font-display text-2xl tracking-wide text-slate-900">Aksi Cepat</h3>
                    <div class="mt-4 space-y-2">
                        <a href="{{ route('admin.lapangan.index') }}" class="btn-secondary w-full">{{ __('Kelola Lapangan') }}</a>
                        <a href="{{ route('admin.jadwal.index') }}" class="btn-secondary w-full">{{ __('Kelola Jadwal') }}</a>
                        <a href="{{ route('admin.booking.index') }}" class="btn-secondary w-full">{{ __('Lihat Semua Booking') }}</a>
                        <a href="{{ route('jadwal.show') }}" target="_blank" rel="noopener" class="btn-ghost w-full">{{ __('Cek Jadwal Publik') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
