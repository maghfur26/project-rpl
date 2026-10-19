<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Verifikasi Pembayaran') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('sukses'))
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-md text-sm">
                    {{ session('sukses') }}
                </div>
            @endif

            @error('alasan')
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-md text-sm">
                    {{ $message }}
                </div>
            @enderror

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <table class="min-w-full text-sm text-gray-800">
                        <thead>
                            <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b border-gray-200">
                                <th class="py-3 pe-4">{{ __('Kode') }}</th>
                                <th class="py-3 pe-4">{{ __('Pelanggan') }}</th>
                                <th class="py-3 pe-4">{{ __('Tanggal') }}</th>
                                <th class="py-3 pe-4">{{ __('Total') }}</th>
                                <th class="py-3 pe-4">{{ __('Bukti') }}</th>
                                <th class="py-3">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($payments as $payment)
                                <tr>
                                    <td class="py-3 pe-4">{{ $payment->booking?->kode_booking ?? '—' }}</td>
                                    <td class="py-3 pe-4">{{ $payment->booking?->user?->nama ?? '—' }}</td>
                                    <td class="py-3 pe-4">{{ $payment->booking?->tanggal ?? '—' }}</td>
                                    <td class="py-3 pe-4">Rp{{ number_format($payment->jumlah, 0, ',', '.') }}</td>
                                    <td class="py-3 pe-4">
                                        @if ($payment->bukti_path)
                                            <a href="{{ route('file.bukti', $payment) }}" target="_blank" rel="noopener" class="underline text-indigo-600 hover:text-indigo-900">
                                                {{ __('Lihat') }}
                                            </a>
                                        @else
                                            <span class="text-gray-500">{{ __('Tidak ada') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <form method="POST" action="{{ route('admin.pembayaran.setujui', $payment) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                                    {{ __('Setujui') }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.pembayaran.tolak', $payment) }}" class="flex items-center gap-2">
                                                @csrf
                                                <input type="text" name="alasan" required maxlength="500" placeholder="{{ __('Alasan penolakan') }}"
                                                       class="border-gray-300 focus:border-indigo-300 focus:ring-indigo-200 rounded-md shadow-sm text-xs w-44">
                                                <button type="submit" class="inline-flex items-center px-3 py-1 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                                    {{ __('Tolak') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-gray-500">{{ __('Tidak ada pembayaran menunggu verifikasi.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
