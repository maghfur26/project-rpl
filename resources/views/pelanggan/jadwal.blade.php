<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Jadwal Slot') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="GET" action="{{ route('jadwal.show') }}" class="flex flex-col sm:flex-row sm:items-end gap-4">
                        <div class="sm:w-64">
                            <x-input-label for="field" :value="__('Lapangan')" />
                            <select id="field" name="field" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach ($fields as $opsi)
                                    <option value="{{ $opsi->id }}" @selected($field !== null && $field->id === $opsi->id)>{{ $opsi->nama }}</option>
                                @endforeach
                            </select>
                        </div>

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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($field === null)
                        <p class="text-gray-500">{{ __('Belum ada lapangan aktif.') }}</p>
                    @else
                        <table class="min-w-full text-sm text-gray-800">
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
                                                @auth
                                                    <a href="{{ route('booking.create', ['field' => $field->id, 'tanggal' => $tanggal, 'jam_mulai' => $slot->jamMulai, 'jam_selesai' => $slot->jamSelesai]) }}" class="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                                        {{ __('Pilih') }}
                                                    </a>
                                                @else
                                                    <a href="{{ route('login') }}" class="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                                        {{ __('Pilih') }}
                                                    </a>
                                                @endauth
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
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
