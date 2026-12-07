<x-app-layout>
    <x-slot name="title">Booking {{ $field->nama }}</x-slot>

    @php
        $tanggalDipilih = \Carbon\Carbon::parse($tanggal);
        $hariStrip = collect(range(0, 6))->map(fn ($i) => now()->startOfDay()->addDays($i));
    @endphp

    <x-page-header eyebrow="Booking" :title="$field->nama" description="Pilih tanggal dan slot jam, cek ringkasan, lalu konfirmasi.">
        <x-slot name="back">
            <a href="{{ route('jadwal.show', ['field' => $field->id, 'tanggal' => $tanggal]) }}" class="inline-flex items-center gap-1.5 transition hover:text-white">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.61l3.22 3.22a.75.75 0 1 1-1.06 1.06l-4.5-4.5a.75.75 0 0 1 0-1.06l4.5-4.5a.75.75 0 0 1 1.06 1.06L5.61 9.25h10.64A.75.75 0 0 1 17 10Z" clip-rule="evenodd" /></svg>
                {{ __('Kembali ke jadwal') }}
            </a>
        </x-slot>

        {{-- Langkah --}}
        <ol class="mt-6 flex flex-wrap items-center gap-2 text-xs font-bold sm:text-sm">
            @foreach (['Pilih slot', 'Konfirmasi', 'Bayar'] as $i => $langkah)
                @php $selesai = $i === 0 && $pilihan !== null; $aktif = ($i === 0 && $pilihan === null) || ($i === 1 && $pilihan !== null); @endphp
                <li class="flex items-center gap-2">
                    <span class="grid h-7 w-7 place-items-center rounded-full {{ $aktif ? 'bg-accent text-pitch-950' : ($selesai ? 'bg-brand-600 text-white' : 'bg-white/10 text-slate-300') }}">
                        {{ $selesai ? '✓' : $i + 1 }}
                    </span>
                    <span class="{{ $aktif ? 'text-white' : 'text-slate-400' }}">{{ $langkah }}</span>
                    @if (! $loop->last)<span class="mx-1 h-px w-6 bg-white/20" aria-hidden="true"></span>@endif
                </li>
            @endforeach
        </ol>
    </x-page-header>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800" role="status">
                <svg class="h-5 w-5 shrink-0 text-brand-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3a1 1 0 0 0-1.4-1.4L9 10.6 7.7 9.3a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd" /></svg>
                {{ session('sukses') }}
            </div>
        @endif

        @if (! ($pilihan !== null && $total !== null) && request()->query('jam_mulai') !== null)
            <div class="flex gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-5 text-sm font-medium text-rose-700" role="alert">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" /></svg>
                <div>
                    {{ __('Pilihan jam tidak tersedia. Silakan pilih slot lain.') }}
                    <x-input-error :messages="$errors->all()" class="mt-2" />
                </div>
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[1fr_380px]">
            {{-- Pemilihan slot --}}
            <div class="min-w-0 space-y-6">
                <div class="card p-5 sm:p-6">
                    <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="field-label">Tanggal</p>
                            <div class="-mx-5 mt-2 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:px-0">
                                @foreach ($hariStrip as $hari)
                                    @php $aktif = $hari->isSameDay($tanggalDipilih); @endphp
                                    <a href="{{ route('booking.create', ['field' => $field->id, 'tanggal' => $hari->toDateString()]) }}"
                                       class="flex w-14 shrink-0 flex-col items-center rounded-2xl border py-2 transition duration-200 {{ $aktif ? 'border-pitch-900 bg-pitch-900 text-white shadow-lg shadow-pitch-900/20' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-400 hover:text-brand-700' }}"
                                       @if ($aktif) aria-current="date" @endif>
                                        <span class="text-[10px] font-bold uppercase tracking-wider {{ $aktif ? 'text-accent' : 'text-slate-400' }}">{{ $hari->isToday() ? 'Hari ini' : $hari->translatedFormat('D') }}</span>
                                        <span class="font-display text-xl font-bold leading-tight">{{ $hari->format('d') }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <form method="GET" action="{{ route('booking.create', $field) }}" class="flex items-end gap-2">
                            <div>
                                <label for="tanggal" class="field-label">Tanggal lain</label>
                                <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal }}" min="{{ now()->toDateString() }}" class="field-input mt-2" />
                            </div>
                            <button type="submit" class="btn-secondary">{{ __('Tampilkan') }}</button>
                        </form>
                    </div>
                </div>

                <div>
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                        <h2 class="text-2xl text-slate-900">{{ __('Pilih Slot') }}</h2>
                        <p class="text-sm font-semibold text-slate-500">{{ $tanggalDipilih->translatedFormat('l, d F Y') }}</p>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4">
                        @forelse ($slots as $slot)
                            <x-slot-card :item="$slot" :field="$field" :tanggal="$tanggal"
                                :terpilih="$pilihan !== null && $pilihan->jamMulai === $slot->jamMulai" />
                        @empty
                            <x-empty-state class="col-span-full" icon="calendar" :title="__('Tidak ada slot untuk tanggal ini.')" description="Coba pilih tanggal lain." />
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Ringkasan --}}
            <aside class="lg:sticky lg:top-28 lg:self-start">
                @if ($pilihan !== null && $total !== null)
                    <div class="card overflow-hidden">
                        <div class="surface-pitch px-6 py-5">
                            <div class="pitch-lines opacity-40" aria-hidden="true"></div>
                            <p class="eyebrow text-accent">{{ __('Ringkasan Booking') }}</p>
                            <p class="mt-2 font-display text-3xl font-bold uppercase text-white">{{ $field->nama }}</p>
                            <p class="text-sm capitalize text-slate-300">{{ $field->jenis_lantai }}</p>
                        </div>

                        {{-- Sobekan tiket --}}
                        <div class="relative h-0 border-t-2 border-dashed border-slate-200" aria-hidden="true">
                            <span class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-slate-50"></span>
                            <span class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-slate-50"></span>
                        </div>

                        <div class="p-6">
                            <dl class="space-y-3 text-sm">
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate-500">{{ __('Tanggal') }}</dt>
                                    <dd class="text-right font-bold text-slate-900">{{ $tanggalDipilih->translatedFormat('l, d F Y') }}</dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate-500">{{ __('Jam') }}</dt>
                                    <dd class="font-bold text-slate-900">{{ $pilihan->jamMulai }}&ndash;{{ $pilihan->jamSelesai }}</dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate-500">{{ __('Harga per jam') }}</dt>
                                    <dd class="font-bold text-slate-900">Rp{{ number_format($pilihan->harga, 0, ',', '.') }}</dd>
                                </div>
                            </dl>

                            <div class="mt-5 flex items-end justify-between border-t border-slate-100 pt-5">
                                <p class="text-sm font-semibold text-slate-500">{{ __('Total pembayaran') }}</p>
                                <p class="font-display text-4xl font-extrabold text-brand-700">Rp{{ number_format($total, 0, ',', '.') }}</p>
                            </div>

                            <form method="POST" action="{{ route('booking.store') }}" class="mt-6">
                                @csrf
                                <input type="hidden" name="field_id" value="{{ $field->id }}" />
                                <input type="hidden" name="tanggal" value="{{ $tanggal }}" />
                                <input type="hidden" name="jam_mulai" value="{{ $pilihan->jamMulai }}" />
                                <input type="hidden" name="jam_selesai" value="{{ $pilihan->jamSelesai }}" />
                                <button type="submit" class="btn-primary w-full py-3">{{ __('Konfirmasi & Bayar') }}</button>
                            </form>
                            <p class="mt-3 text-center text-xs text-slate-500">Slot akan ditahan sementara sampai pembayaran selesai.</p>
                        </div>
                    </div>
                @else
                    <div class="card flex flex-col items-center border-dashed px-6 py-10 text-center">
                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 6v6l4 2" /></svg>
                        </span>
                        <p class="mt-4 font-display text-xl font-bold uppercase text-slate-900">Belum ada slot dipilih</p>
                        <p class="mt-1 text-sm text-slate-500">Klik salah satu slot hijau untuk melihat ringkasan dan total harga.</p>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-app-layout>
