<x-admin-layout>
    <x-slot name="header">
        <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Verifikasi Pembayaran') }}</h2>
        <p class="mt-2 text-slate-600">Konfirmasi pembayaran dari WhatsApp, atau periksa bukti transfer lalu setujui/tolak.</p>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('sukses') }}
            </div>
        @endif

        @error('alasan')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                {{ $message }}
            </div>
        @enderror

        @forelse ($payments as $payment)
            @php $viaWa = $payment->booking?->status === \App\Enums\BookingStatus::MenungguPembayaran; @endphp
            <div class="card overflow-hidden">
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-mono text-sm font-semibold text-slate-900">{{ $payment->booking?->kode_booking ?? '—' }}</p>
                            <x-status-badge :status="$payment->booking?->status ?? 'menunggu_verifikasi'" />
                        </div>
                        <p class="mt-1 text-sm font-medium text-slate-700">{{ $payment->booking?->user?->nama ?? '—' }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $payment->booking?->field?->nama ?? '—' }}
                            <span class="text-slate-300">•</span>
                            {{ $payment->booking ? \Carbon\Carbon::parse($payment->booking->tanggal)->translatedFormat('d M Y') : '—' }}
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <p class="font-display text-3xl tracking-wide text-brand-700">Rp{{ number_format($payment->jumlah, 0, ',', '.') }}</p>
                        @if ($payment->bukti_path)
                            <a href="{{ route('file.bukti', $payment) }}" target="_blank" rel="noopener" class="btn-secondary mt-2 px-3 py-1.5 text-xs">
                                {{ __('Lihat Bukti') }}
                            </a>
                        @elseif ($payment->booking?->status === \App\Enums\BookingStatus::MenungguPembayaran)
                            <span class="mt-2 inline-block text-xs font-semibold text-emerald-700">{{ __('Bayar via WhatsApp — cek chat pelanggan') }}</span>
                        @else
                            <span class="mt-2 inline-block text-xs font-medium text-slate-400">{{ __('Bukti tidak ada') }}</span>
                        @endif
                    </div>
                </div>

                <div class="border-t border-slate-100 bg-slate-50/60 p-5 sm:p-6">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-end">
                        <form method="POST" action="{{ route('admin.pembayaran.setujui', $payment) }}">
                            @csrf
                            <button type="submit" class="btn-primary w-full px-4 py-2 text-xs lg:w-auto">
                                {{ $viaWa ? __('Konfirmasi Lunas (WA)') : __('Setujui') }}
                            </button>
                        </form>

                        @unless ($viaWa)

                        <form method="POST" action="{{ route('admin.pembayaran.tolak', $payment) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            @csrf
                            <input
                                type="text"
                                name="alasan"
                                required
                                maxlength="500"
                                placeholder="{{ __('Alasan penolakan') }}"
                                class="w-full rounded-xl border-slate-300 text-sm shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500 sm:w-56"
                            >
                            <button type="submit" class="inline-flex w-full cursor-pointer items-center justify-center rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-white shadow-sm transition duration-200 hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 sm:w-auto">
                                {{ __('Tolak') }}
                            </button>
                        </form>
                        @endunless
                    </div>
                </div>
            </div>
        @empty
            <div class="card p-10 text-center">
                <p class="text-slate-500">{{ __('Tidak ada pembayaran yang perlu dikonfirmasi.') }}</p>
            </div>
        @endforelse
    </div>
</x-admin-layout>
