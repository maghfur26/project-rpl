<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Pembayaran') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('sukses'))
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-md text-sm">
                    {{ session('sukses') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Transfer Manual') }}</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ __('Lakukan transfer ke rekening berikut, lalu unggah bukti pembayaran.') }}</p>

                    <dl class="mt-4 space-y-2 text-sm text-gray-800">
                        <div class="flex justify-between border-b border-gray-100 pb-2">
                            <dt class="text-gray-500">{{ __('Bank') }}</dt>
                            <dd class="font-medium">{{ config('bank.nama') }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-gray-100 pb-2">
                            <dt class="text-gray-500">{{ __('No. Rekening') }}</dt>
                            <dd class="font-medium">{{ config('bank.no_rek') }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-gray-100 pb-2">
                            <dt class="text-gray-500">{{ __('Atas Nama') }}</dt>
                            <dd class="font-medium">{{ config('bank.atas_nama') }}</dd>
                        </div>
                        <div class="flex justify-between border-b border-gray-100 pb-2">
                            <dt class="text-gray-500">{{ __('Kode Booking') }}</dt>
                            <dd class="font-medium">{{ $booking->kode_booking }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">{{ __('Nominal') }}</dt>
                            <dd class="text-lg font-semibold">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    @if ($booking->expired_at !== null)
                        <p class="mt-4 text-sm text-gray-600">
                            {{ __('Bayar sebelum') }}
                            <span id="hitung-mundur" class="font-medium text-red-600" data-deadline="{{ $booking->expired_at->getTimestamp() }}">{{ $booking->expired_at->format('d/m/Y H:i') }}</span>
                        </p>
                    @endif
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Bayar via Midtrans') }}</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ __('Atau bayar instan lewat Midtrans (kartu, bank, e-wallet). Sesuai batas waktu booking.') }}</p>

                    <form method="POST" action="{{ route('pembayaran.midtrans', $booking) }}" class="mt-4">
                        @csrf
                        <x-primary-button>{{ __('Bayar via Midtrans') }}</x-primary-button>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Unggah Bukti Pembayaran') }}</h3>
                    <form method="POST" action="{{ route('pembayaran.upload', $booking) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <x-input-label for="bukti" :value="__('File bukti (JPG, PNG, atau PDF, maks. 2 MB)')" />
                            <input id="bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full text-sm text-gray-700" />
                            <x-input-error :messages="$errors->get('bukti')" class="mt-2" />
                        </div>
                        <x-primary-button>{{ __('Unggah & Bayar') }}</x-primary-button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var el = document.getElementById('hitung-mundur');
            if (!el) return;
            var deadline = parseInt(el.dataset.deadline, 10) * 1000;
            var timer = setInterval(function () {
                var sisa = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                var menit = Math.floor(sisa / 60);
                var detik = sisa % 60;
                el.textContent = menit + ':' + String(detik).padStart(2, '0') + ' lagi';
                if (sisa === 0) clearInterval(timer);
            }, 1000);
        })();
    </script>
</x-app-layout>
