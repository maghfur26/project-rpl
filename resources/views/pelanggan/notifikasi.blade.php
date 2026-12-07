<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Notifikasi') }}</h2>
        <p class="mt-2 text-slate-600">Update status booking dan pembayaran ada di sini.</p>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card overflow-hidden">
            <ul class="divide-y divide-slate-100">
                @forelse ($notifications as $notification)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:px-6 {{ $notification->dibaca ? '' : 'bg-brand-50/60' }}">
                        <div class="flex min-w-0 gap-3">
                            <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $notification->dibaca ? 'bg-slate-300' : 'bg-brand-600' }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="text-sm {{ $notification->dibaca ? 'font-medium text-slate-700' : 'font-bold text-slate-900' }}">
                                    {{ $notification->judul }}
                                </p>
                                <p class="mt-1 text-sm text-slate-600">{{ $notification->pesan }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ $notification->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                        </div>

                        <div class="shrink-0 sm:pt-1">
                            @if ($notification->dibaca)
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('Dibaca') }}</span>
                            @else
                                <form method="POST" action="{{ route('notifikasi.baca', $notification) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs">
                                        {{ __('Tandai Dibaca') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">{{ __('Belum ada notifikasi.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-app-layout>
