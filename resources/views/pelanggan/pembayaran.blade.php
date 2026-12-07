<x-app-layout>
    <x-slot name="title">Pembayaran {{ $booking->kode_booking }}</x-slot>

    @php
        $nomorWa = preg_replace('/\D/', '', (string) config('kontak.whatsapp'));
        if (str_starts_with($nomorWa, '0')) {
            $nomorWa = '62'.substr($nomorWa, 1);
        }

        $tanggalMain = \Carbon\Carbon::parse($booking->tanggal)->translatedFormat('l, d F Y');
        $jamMain = substr($booking->jam_mulai, 0, 5).'–'.substr($booking->jam_selesai, 0, 5);
        $total = 'Rp'.number_format($booking->total_harga, 0, ',', '.');

        $pesanWa = implode("\n", [
            'Halo admin FutsalBook, saya ingin melakukan pembayaran booking berikut:',
            '',
            'Kode booking: '.$booking->kode_booking,
            'Lapangan: '.($booking->field->nama ?? '-'),
            'Tanggal: '.$tanggalMain,
            'Jam: '.$jamMain,
            'Total: '.$total,
            'Nama: '.(auth()->user()->nama ?? '-'),
            '',
            'Mohon info cara pembayarannya. Terima kasih.',
        ]);
        $tautanWa = 'https://wa.me/'.$nomorWa.'?text='.rawurlencode($pesanWa);
    @endphp

    <x-page-header eyebrow="Pembayaran" :title="__('Selesaikan Pembayaran')" description="Pembayaran dikonfirmasi langsung dengan admin lewat WhatsApp.">
        <x-slot name="back">
            <a href="{{ route('riwayat.show', $booking) }}" class="inline-flex items-center gap-1.5 transition hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.61l3.22 3.22a.75.75 0 1 1-1.06 1.06l-4.5-4.5a.75.75 0 0 1 0-1.06l4.5-4.5a.75.75 0 0 1 1.06 1.06L5.61 9.25h10.64A.75.75 0 0 1 17 10Z" clip-rule="evenodd" /></svg>
                {{ __('Detail booking') }}
            </a>
        </x-slot>
    </x-page-header>

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800" role="status">
                <svg class="h-5 w-5 shrink-0 text-brand-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd" /></svg>
                {{ session('sukses') }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[1fr_1.1fr]">
            {{-- Tiket booking --}}
            <div class="card overflow-hidden lg:self-start">
                <div class="surface-pitch px-6 py-5">
                    <div class="pitch-lines opacity-40" aria-hidden="true"></div>
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-accent">Kode booking</p>
                    <p class="mt-1 font-mono text-2xl font-bold tracking-wider text-white">{{ $booking->kode_booking }}</p>
                </div>
                <div class="relative h-0 border-t-2 border-dashed border-slate-200" aria-hidden="true">
                    <span class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-slate-50"></span>
                    <span class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-slate-50"></span>
                </div>
                <dl class="space-y-3 p-6 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Lapangan</dt>
                        <dd class="text-right font-bold text-slate-900">{{ $booking->field->nama ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Tanggal</dt>
                        <dd class="text-right font-bold text-slate-900">{{ $tanggalMain }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Jam</dt>
                        <dd class="font-bold text-slate-900">{{ $jamMain }}</dd>
                    </div>
                    <div class="flex items-end justify-between gap-4 border-t border-slate-100 pt-4">
                        <dt class="font-semibold text-slate-500">Total bayar</dt>
                        <dd class="font-display text-4xl font-extrabold text-brand-700">{{ $total }}</dd>
                    </div>
                </dl>
            </div>

            <div class="space-y-6">
                @if ($booking->expired_at !== null)
                    <div class="flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5">
                        <div>
                            <p class="text-sm font-bold text-amber-900">{{ __('Sisa waktu pembayaran') }}</p>
                            <p class="mt-0.5 text-xs text-amber-700">{{ __('Booking otomatis kedaluwarsa jika melewati batas ini.') }}</p>
                        </div>
                        <span id="hitung-mundur" class="shrink-0 font-display text-3xl font-bold tabular-nums text-amber-800" data-deadline="{{ $booking->expired_at->getTimestamp() }}">{{ $booking->expired_at->format('d/m/Y H:i') }}</span>
                    </div>
                @endif

                {{-- WhatsApp --}}
                <div class="card p-6 sm:p-7">
                    <div class="flex items-center gap-4">
                        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-[#25D366]/10 text-[#128C4B]">
                            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.93.95-3.48-.22-.36a9.4 9.4 0 0 1-1.44-5.02c0-5.2 4.23-9.43 9.44-9.43a9.38 9.38 0 0 1 9.43 9.44c0 5.2-4.24 9.43-9.44 9.43m8.03-17.47A11.3 11.3 0 0 0 12.05.7C5.79.7.7 5.79.7 12.04c0 2 .52 3.95 1.52 5.67L.6 23.6l6.02-1.58a11.33 11.33 0 0 0 5.42 1.38h.01c6.25 0 11.34-5.09 11.35-11.34 0-3.03-1.18-5.88-3.32-8.03" /></svg>
                        </span>
                        <div>
                            <h2 class="text-2xl text-slate-900">Bayar via WhatsApp</h2>
                            <p class="text-sm text-slate-500">Admin akan membalas dengan instruksi pembayaran.</p>
                        </div>
                    </div>

                    <ol class="mt-6 space-y-3 text-sm text-slate-600">
                        @foreach ([
                            'Tekan tombol di bawah — pesan berisi detail booking sudah terisi otomatis.',
                            'Kirim pesan dan ikuti instruksi pembayaran dari admin.',
                            'Setelah dikonfirmasi admin, status booking berubah dan kamu mendapat notifikasi.',
                        ] as $i => $langkah)
                            <li class="flex gap-3">
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-pitch-900 text-xs font-extrabold text-accent">{{ $i + 1 }}</span>
                                <span>{{ $langkah }}</span>
                            </li>
                        @endforeach
                    </ol>

                    <a href="{{ $tautanWa }}" target="_blank" rel="noopener"
                       class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#25D366] px-5 py-3.5 text-base font-extrabold text-pitch-950 shadow-lg shadow-[#25D366]/25 transition duration-200 hover:-translate-y-0.5 hover:bg-[#20bd5a] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#25D366] focus-visible:ring-offset-2">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M2.01 21 23 12 2.01 3 2 10l15 2-15 2z" /></svg>
                        {{ __('Hubungi Admin via WhatsApp') }}
                    </a>
                    <p class="mt-3 text-center text-xs text-slate-500">Sertakan kode <span class="font-mono font-bold text-slate-700">{{ $booking->kode_booking }}</span> saat chat dengan admin.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var el = document.getElementById('hitung-mundur');
            if (!el) return;
            var deadline = parseInt(el.dataset.deadline, 10) * 1000;
            var tick = function () {
                var sisa = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                var menit = Math.floor(sisa / 60);
                var detik = sisa % 60;
                el.textContent = sisa === 0 ? 'Habis' : menit + ':' + String(detik).padStart(2, '0');
                if (sisa === 0) clearInterval(timer);
            };
            var timer = setInterval(tick, 1000);
            tick();
        })();
    </script>
</x-app-layout>
