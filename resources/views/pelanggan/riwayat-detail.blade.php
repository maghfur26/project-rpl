<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Detail Booking') }}</h2>
        <p class="mt-2 text-slate-600">{{ $booking->kode_booking }}</p>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('sukses') }}
            </div>
        @endif

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50 px-5 py-4 sm:px-6">
                <div>
                    <p class="text-sm text-slate-500">{{ __('Kode Booking') }}</p>
                    <p class="font-display text-2xl tracking-wide text-slate-900">{{ $booking->kode_booking }}</p>
                </div>
                <x-status-badge :status="$booking->status" />
            </div>

            <dl class="grid grid-cols-1 gap-4 p-5 text-sm sm:grid-cols-2 sm:p-6">
                <div>
                    <dt class="text-slate-500">{{ __('Lapangan') }}</dt>
                    <dd class="font-semibold text-slate-900">{{ $booking->field?->nama ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">{{ __('Tanggal') }}</dt>
                    <dd class="font-semibold text-slate-900">{{ \Carbon\Carbon::parse($booking->tanggal)->translatedFormat('d F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">{{ __('Jam') }}</dt>
                    <dd class="font-semibold text-slate-900">{{ $booking->jam_mulai }}&ndash;{{ $booking->jam_selesai }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">{{ __('Total') }}</dt>
                    <dd class="font-display text-2xl tracking-wide text-brand-700">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</dd>
                </div>
                @if ($booking->alasan)
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">{{ __('Alasan') }}</dt>
                        <dd class="font-medium text-slate-900">{{ $booking->alasan }}</dd>
                    </div>
                @endif
            </dl>

            @if ($booking->status === \App\Enums\BookingStatus::MenungguPembayaran)
                <div class="border-t border-slate-100 p-5 sm:p-6">
                    <a href="{{ route('pembayaran.show', $booking) }}" class="btn-primary">
                        {{ __('Bayar Sekarang') }}
                    </a>
                </div>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50 px-5 py-4 sm:px-6">
                <h3 class="font-display text-2xl tracking-wide text-slate-900">{{ __('Riwayat Pembayaran') }}</h3>
            </div>

            <ul class="divide-y divide-slate-100">
                @forelse ($booking->payments as $payment)
                    <li class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <div>
                            <p class="font-semibold text-slate-900">{{ ucfirst(str_replace('_', ' ', $payment->metode->value)) }}</p>
                            <p class="text-sm text-slate-500">{{ $payment->bukti_path ?? __('Belum ada bukti') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <p class="font-semibold text-slate-900">Rp{{ number_format($payment->jumlah, 0, ',', '.') }}</p>
                            <x-status-badge :status="$payment->status" />
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-slate-500 sm:px-6">{{ __('Belum ada pembayaran.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
