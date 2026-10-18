<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Beranda') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-2xl font-semibold text-gray-800">
                        Sewa lapangan futsal dengan mudah
                    </h3>
                    <p class="mt-2 text-gray-600">
                        Pilih lapangan, cek jadwal slot yang tersedia, dan booking online kapan saja.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('jadwal.show') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ __('Lihat Jadwal') }}
                        </a>
                    </div>
                </div>
            </div>

            <div>
                <h3 class="text-lg font-semibold text-gray-800">
                    {{ __('Lapangan Tersedia') }}
                </h3>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse ($fields as $lapangan)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg flex flex-col">
                            <div class="p-6 flex-1">
                                <h4 class="text-lg font-semibold text-gray-900">{{ $lapangan->nama }}</h4>
                                <p class="mt-1 text-sm text-gray-500">{{ $lapangan->jenis_lantai }}</p>
                                <p class="mt-3 text-sm text-gray-600">{{ $lapangan->deskripsi }}</p>
                            </div>
                            <div class="px-6 pb-6 flex gap-2">
                                <a href="{{ route('lapangan.show', $lapangan->id) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    {{ __('Detail') }}
                                </a>
                                <a href="{{ route('jadwal.show', ['field' => $lapangan->id]) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    {{ __('Lihat Jadwal') }}
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-gray-500">{{ __('Belum ada lapangan aktif.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
