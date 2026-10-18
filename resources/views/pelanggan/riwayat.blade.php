<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Riwayat Booking') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('sukses'))
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-md text-sm">
                    {{ session('sukses') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <table class="min-w-full text-sm text-gray-800">
                        <thead>
                            <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b border-gray-200">
                                <th class="py-3 pe-4">{{ __('Kode') }}</th>
                                <th class="py-3 pe-4">{{ __('Lapangan') }}</th>
                                <th class="py-3 pe-4">{{ __('Tanggal') }}</th>
                                <th class="py-3 pe-4">{{ __('Jam') }}</th>
                                <th class="py-3 pe-4">{{ __('Total') }}</th>
                                <th class="py-3 pe-4">{{ __('Status') }}</th>
                                <th class="py-3">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($bookings as $booking)
                                <tr>
                                    <td class="py-3 pe-4">{{ $booking->kode_booking }}</td>
                                    <td class="py-3 pe-4">{{ $booking->field?->nama ?? '—' }}</td>
                                    <td class="py-3 pe-4">{{ $booking->tanggal }}</td>
                                    <td class="py-3 pe-4">{{ $booking->jam_mulai }}–{{ $booking->jam_selesai }}</td>
                                    <td class="py-3 pe-4">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</td>
                                    <td class="py-3 pe-4">{{ ucfirst(str_replace('_', ' ', $booking->status->value)) }}</td>
                                    <td class="py-3">
                                        <a href="{{ route('riwayat.show', $booking) }}" class="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                            {{ __('Detail') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-4 text-gray-500">{{ __('Belum ada booking.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
