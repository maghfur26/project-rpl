<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Booking') }} — {{ $field->nama }}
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
                    <form method="GET" action="{{ route('booking.create', $field) }}" class="flex flex-col sm:flex-row sm:items-end gap-4">
                        <div class="sm:w-48">
                            <x-input-label for="tanggal" :value="__('Tanggal')" />
                            <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal }}" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" />
                        </div>
                        <div>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Tampilkan') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            @if ($pilihan !== null && $total !== null)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900">{{ __('Ringkasan Booking') }}</h3>
                        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm text-gray-800">
                            <div>
                                <dt class="text-gray-500">{{ __('Lapangan') }}</dt>
                                <dd class="font-medium">{{ $field->nama }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">{{ __('Tanggal') }}</dt>
                                <dd class="font-medium">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">{{ __('Jam') }}</dt>
                                <dd class="font-medium">{{ $pilihan->jamMulai }}–{{ $pilihan->jamSelesai }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">{{ __('Harga per jam') }}</dt>
                                <dd class="font-medium">Rp{{ number_format($pilihan->harga, 0, ',', '.') }}</dd>
                            </div>
                            <div class="sm:col-span-2 border-t border-gray-200 pt-4">
                                <dt class="text-gray-500">{{ __('Total') }}</dt>
                                <dd class="text-xl font-semibold">Rp{{ number_format($total, 0, ',', '.') }}</dd>
                            </div>
                        </dl>

                        <form method="POST" action="{{ route('booking.store') }}" class="mt-6">
                            @csrf
                            <input type="hidden" name="field_id" value="{{ $field->id }}" />
                            <input type="hidden" name="tanggal" value="{{ $tanggal }}" />
                            <input type="hidden" name="jam_mulai" value="{{ $pilihan->jamMulai }}" />
                            <input type="hidden" name="jam_selesai" value="{{ $pilihan->jamSelesai }}" />
                            <x-primary-button>{{ __('Konfirmasi & Bayar') }}</x-primary-button>
                        </form>
                    </div>
                </div>
            @elseif (request()->query('jam_mulai') !== null)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-sm text-red-600">
                        {{ __('Pilihan jam tidak tersedia. Silakan pilih slot lain.') }}
                        <x-input-error :messages="$errors->all()" class="mt-2" />
                    </div>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Pilih Slot') }}</h3>
                    <table class="mt-4 min-w-full text-sm text-gray-800">
                        <thead>
                            <tr class="text-left text-xs font-medium text-gray-500 uppercase tracking-wider border-b border-gray-200">
                                <th class="py-3 pe-4">{{ __('Jam') }}</th>
                                <th class="py-3 pe-4">{{ __('Harga') }}</th>
                                <th class="py-3 pe-4">{{ __('Status') }}</th>
                                <th class="py-3">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($slots as $slot)
                                <tr>
                                    <td class="py-3 pe-4">{{ $slot->jamMulai }}–{{ $slot->jamSelesai }}</td>
                                    <td class="py-3 pe-4">Rp{{ number_format($slot->harga, 0, ',', '.') }}</td>
                                    <td class="py-3 pe-4">{{ ucfirst($slot->status->value) }}</td>
                                    <td class="py-3">
                                        @if ($slot->bisaDipilih)
                                            <a href="{{ route('booking.create', ['field' => $field->id, 'tanggal' => $tanggal, 'jam_mulai' => $slot->jamMulai, 'jam_selesai' => $slot->jamSelesai]) }}" class="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                                {{ __('Pilih') }}
                                            </a>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-gray-500">{{ __('Tidak ada slot untuk tanggal ini.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
