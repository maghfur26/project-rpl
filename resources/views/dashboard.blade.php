<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Dashboard') }}</h2>
        <p class="mt-2 text-slate-600">{{ __('Selamat datang kembali.') }}</p>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card p-6 sm:p-8">
            <p class="text-slate-700">{{ __("Kamu sudah masuk ke FutsalBook.") }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('jadwal.show') }}" class="btn-primary">{{ __('Cek Jadwal') }}</a>
                <a href="{{ route('lapangan.index') }}" class="btn-secondary">{{ __('Lihat Lapangan') }}</a>
            </div>
        </div>
    </div>
</x-app-layout>
