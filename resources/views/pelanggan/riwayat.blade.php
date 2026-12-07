<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Riwayat Booking') }}</h2>
        <p class="mt-2 text-slate-600">Semua booking yang pernah kamu buat.</p>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-4 px-4 py-12 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('sukses') }}
            </div>
        @endif

        @forelse ($bookings as $booking)
            <div class="card card-hover p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-display text-xl tracking-wide text-slate-900">{{ $booking->kode_booking }}</p>
                            <x-status-badge :status="$booking->status" />
                        </div>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $booking->field?->nama ?? '—' }}
                            <span class="text-slate-300">•</span>
                            {{ \Carbon\Carbon::parse($booking->tanggal)->translatedFormat('d M Y') }}
                            <span class="text-slate-300">•</span>
                            {{ $booking->jam_mulai }}&ndash;{{ $booking->jam_selesai }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-4 sm:justify-end">
                        <p class="font-display text-2xl tracking-wide text-brand-700">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</p>
                        <a href="{{ route('riwayat.show', $booking) }}" class="btn-secondary px-4 py-2 text-xs">
                            {{ __('Detail') }}
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center">
                <p class="text-slate-500">{{ __('Belum ada booking.') }}</p>
                <a href="{{ route('jadwal.show') }}" class="btn-primary mt-4">{{ __('Cek Jadwal') }}</a>
            </div>
        @endforelse
    </div>
</x-app-layout>
