<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Daftar Booking') }}</h2>
        <p class="mt-2 text-slate-600">Semua booking pelanggan beserta status terbarunya.</p>
    </x-slot>

    @php
        $total = $bookings->count();
        $menungguPembayaran = $bookings->where('status', \App\Enums\BookingStatus::MenungguPembayaran)->count();
        $menungguVerifikasi = $bookings->where('status', \App\Enums\BookingStatus::MenungguVerifikasi)->count();
        $dikonfirmasi = $bookings->where('status', \App\Enums\BookingStatus::Dikonfirmasi)->count();
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total</p>
                <p class="stat-value mt-1">{{ $total }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Menunggu Bayar</p>
                <p class="stat-value mt-1 text-amber-600">{{ $menungguPembayaran }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Verifikasi</p>
                <p class="stat-value mt-1 text-sky-600">{{ $menungguVerifikasi }}</p>
            </div>
            <div class="card p-4">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Dikonfirmasi</p>
                <p class="stat-value mt-1 text-emerald-600">{{ $dikonfirmasi }}</p>
            </div>
        </div>

        <div class="space-y-3">
            @forelse ($bookings as $booking)
                <div class="card card-hover p-4 sm:p-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 font-display text-lg text-brand-700">
                                {{ mb_substr($booking->user?->nama ?? 'U', 0, 1) }}
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $booking->kode_booking }}</p>
                                    <x-status-badge :status="$booking->status" />
                                </div>
                                <p class="mt-1 text-sm font-medium text-slate-700">
                                    {{ $booking->user?->nama ?? '—' }}
                                    <span class="text-slate-300">•</span>
                                    {{ $booking->field?->nama ?? '—' }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ \Carbon\Carbon::parse($booking->tanggal)->translatedFormat('d M Y') }}
                                    <span class="text-slate-300">•</span>
                                    {{ $booking->jam_mulai }}&ndash;{{ $booking->jam_selesai }}
                                </p>
                            </div>
                        </div>

                        <p class="font-display text-2xl tracking-wide text-brand-700">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</p>
                    </div>
                </div>
            @empty
                <div class="card p-10 text-center">
                    <p class="text-slate-500">{{ __('Belum ada booking.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</x-admin-layout>
