<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Detail Booking') }} — {{ $booking->kode_booking }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('sukses'))
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-md text-sm">
                    {{ session('sukses') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm text-gray-800">
                        <div>
                            <dt class="text-gray-500">{{ __('Kode Booking') }}</dt>
                            <dd class="font-medium">{{ $booking->kode_booking }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">{{ __('Status') }}</dt>
                            <dd class="font-medium">{{ ucfirst(str_replace('_', ' ', $booking->status->value)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">{{ __('Lapangan') }}</dt>
                            <dd class="font-medium">{{ $booking->field?->nama ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">{{ __('Tanggal') }}</dt>
                            <dd class="font-medium">{{ $booking->tanggal }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">{{ __('Jam') }}</dt>
                            <dd class="font-medium">{{ $booking->jam_mulai }}–{{ $booking->jam_selesai }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">{{ __('Total') }}</dt>
                            <dd class="font-medium">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</dd>
                        </div>
                        @if ($booking->alasan)
                            <div class="sm:col-span-2">
                                <dt class="text-gray-500">{{ __('Alasan') }}</dt>
                                <dd class="font-medium">{{ $booking->alasan }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($booking->status === \App\Enums\BookingStatus::MenungguPembayaran)
                        <div class="mt-6">
                            <a href="{{ route('pembayaran.show', $booking) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Bayar Sekarang') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Riwayat Pembayaran') }}</h3>
                    <table class="mt-4 min-w-full text-sm text-gray-800">
                        <thead>
                            <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b border-gray-200">
                                <th class="py-3 pe-4">{{ __('Metode') }}</th>
                                <th class="py-3 pe-4">{{ __('Jumlah') }}</th>
                                <th class="py-3 pe-4">{{ __('Status') }}</th>
                                <th class="py-3">{{ __('Bukti') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($booking->payments as $payment)
                                <tr>
                                    <td class="py-3 pe-4">{{ ucfirst(str_replace('_', ' ', $payment->metode->value)) }}</td>
                                    <td class="py-3 pe-4">Rp{{ number_format($payment->jumlah, 0, ',', '.') }}</td>
                                    <td class="py-3 pe-4">{{ ucfirst(str_replace('_', ' ', $payment->status->value)) }}</td>
                                    <td class="py-3">{{ $payment->bukti_path ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-gray-500">{{ __('Belum ada pembayaran.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
