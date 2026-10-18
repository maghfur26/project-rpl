<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $field->nama }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-col lg:flex-row gap-6">
                        <div class="lg:w-1/2">
                            @if ($field->foto)
                                <img src="{{ asset('storage/'.$field->foto) }}" alt="{{ $field->nama }}" class="w-full h-64 object-cover rounded-md" />
                            @else
                                <div class="w-full h-64 bg-gray-200 rounded-md flex items-center justify-center text-gray-500">
                                    {{ __('Foto tidak tersedia') }}
                                </div>
                            @endif
                        </div>

                        <div class="lg:w-1/2">
                            <h3 class="text-xl font-semibold text-gray-900">{{ $field->nama }}</h3>
                            <p class="mt-1 text-sm text-gray-500">{{ __('Jenis lantai') }}: {{ $field->jenis_lantai }}</p>
                            <p class="mt-4 text-sm text-gray-600">{{ $field->deskripsi }}</p>

                            <div class="mt-6">
                                <a href="{{ route('jadwal.show', ['field' => $field->id]) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    {{ __('Lihat Jadwal') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
