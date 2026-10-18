<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Notifikasi') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <ul class="divide-y divide-gray-200">
                        @forelse ($notifications as $notification)
                            <li class="py-4 flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 {{ $notification->dibaca ? '' : 'font-bold' }}">
                                        {{ $notification->judul }}
                                    </p>
                                    <p class="mt-1 text-sm text-gray-600">{{ $notification->pesan }}</p>
                                    <p class="mt-1 text-xs text-gray-400">{{ $notification->created_at?->format('d/m/Y H:i') }}</p>
                                </div>
                                <div class="shrink-0 flex items-center gap-2">
                                    @if ($notification->dibaca)
                                        <span class="text-xs text-gray-400 uppercase tracking-wider">{{ __('Dibaca') }}</span>
                                    @else
                                        <form method="POST" action="{{ route('notifikasi.baca', $notification) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center px-3 py-1 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                                {{ __('Tandai Dibaca') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-gray-500">{{ __('Belum ada notifikasi.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
