<x-app-layout>
    <x-slot name="title">{{ $field->nama }}</x-slot>

    @php
        $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $jamOperasional = $field->operatingHours->sortBy('hari')->keyBy('hari');
        $tarif = $field->pricing->sortBy('jam_mulai')->groupBy(fn ($p) => $p->tipe_hari instanceof \BackedEnum ? $p->tipe_hari->value : $p->tipe_hari);
        $labelTipe = ['kerja' => 'Hari kerja (Sen–Jum)', 'akhir_pekan' => 'Akhir pekan (Sab–Min)'];
        $hargaMulai = $field->pricing->min('harga_per_jam');
        $hariIni = now()->isoWeekday();
    @endphp

    <x-page-header eyebrow="Detail lapangan" :title="$field->nama" :description="$field->deskripsi">
        <x-slot name="back">
            <a href="{{ route('lapangan.index') }}" class="inline-flex items-center gap-1.5 transition hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.61l3.22 3.22a.75.75 0 1 1-1.06 1.06l-4.5-4.5a.75.75 0 0 1 0-1.06l4.5-4.5a.75.75 0 0 1 1.06 1.06L5.61 9.25h10.64A.75.75 0 0 1 17 10Z" clip-rule="evenodd" /></svg>
                {{ __('Kembali ke daftar lapangan') }}
            </a>
        </x-slot>
        <div class="mt-5 flex flex-wrap gap-2">
            <span class="badge bg-white/10 capitalize text-white ring-1 ring-white/20">{{ $field->jenis_lantai }}</span>
            <span class="badge bg-accent/15 text-accent ring-1 ring-accent/30">● {{ __('Aktif') }}</span>
            <span class="badge bg-white/10 text-white ring-1 ring-white/20">60 menit / slot</span>
        </div>
    </x-page-header>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-[1.45fr_1fr]">
            <div class="space-y-8">
                <div class="relative aspect-[16/10] overflow-hidden rounded-3xl border border-slate-200 bg-pitch-900 shadow-sm">
                    @if ($field->foto)
                        <img src="{{ asset('storage/'.$field->foto) }}" alt="{{ $field->nama }}" class="absolute inset-0 h-full w-full object-cover" />
                    @else
                        <x-pitch-art :jenis="$field->jenis_lantai" class="absolute inset-0 h-full w-full" />
                        <span class="badge absolute bottom-4 left-4 bg-white/95 text-slate-700 shadow-sm">{{ __('Ilustrasi — foto belum tersedia') }}</span>
                    @endif
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    {{-- Tarif --}}
                    <section class="card p-6">
                        <h2 class="font-display text-2xl text-slate-900">Tarif per jam</h2>
                        @forelse ($tarif as $tipe => $daftar)
                            <div class="mt-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $labelTipe[$tipe] ?? ucfirst(str_replace('_', ' ', $tipe)) }}</p>
                                <ul class="mt-2 divide-y divide-slate-100">
                                    @foreach ($daftar as $p)
                                        <li class="flex items-center justify-between py-2 text-sm">
                                            <span class="font-semibold text-slate-600">{{ substr($p->jam_mulai, 0, 5) }}–{{ substr($p->jam_selesai, 0, 5) }}</span>
                                            <span class="font-bold text-slate-900">Rp{{ number_format($p->harga_per_jam, 0, ',', '.') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <p class="mt-3 text-sm text-slate-500">Tarif belum diatur — cek harga di halaman jadwal.</p>
                        @endforelse
                    </section>

                    {{-- Jam operasional --}}
                    <section class="card p-6">
                        <h2 class="font-display text-2xl text-slate-900">Jam operasional</h2>
                        <ul class="mt-4 space-y-1.5 text-sm">
                            @foreach ($namaHari as $nomor => $nama)
                                @php $jam = $jamOperasional->get($nomor); @endphp
                                <li class="flex items-center justify-between rounded-lg px-2.5 py-1.5 {{ $nomor === $hariIni ? 'bg-brand-50 font-bold text-brand-800' : 'text-slate-600' }}">
                                    <span>{{ $nama }}@if ($nomor === $hariIni) <span class="text-xs font-semibold">(hari ini)</span>@endif</span>
                                    @if ($jam && $jam->jam_buka && $jam->jam_tutup)
                                        <span class="font-semibold">{{ substr($jam->jam_buka, 0, 5) }}–{{ substr($jam->jam_tutup, 0, 5) }}</span>
                                    @else
                                        <span class="font-semibold text-rose-500">Tutup</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                </div>
            </div>

            {{-- Kartu pemesanan --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="card overflow-hidden">
                    <div class="surface-pitch px-6 py-6">
                        <div class="pitch-lines opacity-50" aria-hidden="true"></div>
                        <p class="text-sm font-semibold text-slate-300">Harga mulai</p>
                        <p class="mt-1 font-display text-5xl font-extrabold text-accent">
                            @if ($hargaMulai)
                                Rp{{ number_format($hargaMulai, 0, ',', '.') }}<span class="text-xl font-bold text-slate-300">/jam</span>
                            @else
                                —
                            @endif
                        </p>
                    </div>
                    <div class="p-6">
                        <ul class="space-y-3 text-sm text-slate-600">
                            @foreach (['Slot real-time, anti bentrok jadwal', 'Konfirmasi pembayaran cepat via WhatsApp', 'Status booking dikabari lewat notifikasi'] as $poin)
                                <li class="flex gap-2.5">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-brand-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd" /></svg>
                                    {{ $poin }}
                                </li>
                            @endforeach
                        </ul>

                        <a href="{{ route('jadwal.show', ['field' => $field->id]) }}" class="btn-primary mt-6 w-full py-3">
                            {{ __('Lihat Jadwal & Booking') }}
                        </a>
                        <p class="mt-3 text-center text-xs text-slate-500">Konfirmasi booking dan pembayaran diproses online.</p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
