<x-app-layout>
    <x-slot name="title">Jadwal slot</x-slot>

    @php
        $tanggalDipilih = \Carbon\Carbon::parse($tanggal);
        $hariStrip = collect(range(0, 6))->map(fn ($i) => now()->startOfDay()->addDays($i));
        $koleksiSlot = collect($slots);
        $jumlahTersedia = $koleksiSlot->where('bisaDipilih', true)->count();
    @endphp

    <x-page-header
        eyebrow="Jadwal"
        :title="__('Jadwal Slot')"
        description="Pilih lapangan dan tanggal, lalu klik slot hijau untuk langsung booking."
    />

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($field === null)
            <x-empty-state icon="calendar" :title="__('Belum ada lapangan aktif.')" description="Jadwal akan muncul setelah admin membuka lapangan." />
        @else
            <div class="card p-5 sm:p-6">
                {{-- Pilih lapangan --}}
                <p class="field-label">Lapangan</p>
                <div class="-mx-5 mt-2 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:flex-wrap sm:px-0">
                    @foreach ($fields as $opsi)
                        <a href="{{ route('jadwal.show', ['field' => $opsi->id, 'tanggal' => $tanggal]) }}"
                           class="chip shrink-0 {{ $field->id === $opsi->id ? 'chip-active' : '' }}"
                           @if ($field->id === $opsi->id) aria-current="true" @endif>
                            {{ $opsi->nama }}
                            <span class="text-xs font-medium capitalize opacity-70">{{ $opsi->jenis_lantai }}</span>
                        </a>
                    @endforeach
                </div>

                {{-- Strip tanggal --}}
                <div class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                    <div class="min-w-0 flex-1">
                        <p class="field-label">Tanggal</p>
                        <div class="-mx-5 mt-2 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:px-0">
                            @foreach ($hariStrip as $hari)
                                @php $aktif = $hari->isSameDay($tanggalDipilih); @endphp
                                <a href="{{ route('jadwal.show', ['field' => $field->id, 'tanggal' => $hari->toDateString()]) }}"
                                   class="flex w-16 shrink-0 flex-col items-center rounded-2xl border py-2.5 transition duration-200 {{ $aktif ? 'border-pitch-900 bg-pitch-900 text-white shadow-lg shadow-pitch-900/20' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-400 hover:text-brand-700' }}"
                                   @if ($aktif) aria-current="date" @endif>
                                    <span class="text-[11px] font-bold uppercase tracking-wider {{ $aktif ? 'text-accent' : 'text-slate-400' }}">
                                        {{ $hari->isToday() ? 'Hari ini' : $hari->translatedFormat('D') }}
                                    </span>
                                    <span class="font-display text-2xl font-bold leading-tight">{{ $hari->format('d') }}</span>
                                    <span class="text-[11px] font-semibold opacity-70">{{ $hari->translatedFormat('M') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <form method="GET" action="{{ route('jadwal.show') }}" class="flex items-end gap-2">
                        <input type="hidden" name="field" value="{{ $field->id }}" />
                        <div>
                            <label for="tanggal" class="field-label">Tanggal lain</label>
                            <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal }}" min="{{ now()->toDateString() }}" class="field-input mt-2" />
                        </div>
                        <button type="submit" class="btn-secondary">{{ __('Tampilkan') }}</button>
                    </form>
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">{{ $tanggalDipilih->translatedFormat('l, d F Y') }}</p>
                    <h2 class="mt-1 text-3xl text-slate-900">{{ $field->nama }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        <span class="font-bold text-brand-700">{{ $jumlahTersedia }}</span> dari {{ $koleksiSlot->count() }} slot masih kosong
                    </p>
                </div>

                <ul class="flex flex-wrap gap-x-4 gap-y-2 text-xs font-semibold text-slate-600" aria-label="Keterangan warna">
                    <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-brand-500"></span>Tersedia</li>
                    <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-amber-400"></span>Ditahan</li>
                    <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-slate-300"></span>Terpesan</li>
                    <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-rose-400"></span>Diblokir</li>
                </ul>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5">
                @forelse ($slots as $slot)
                    <x-slot-card :item="$slot" :field="$field" :tanggal="$tanggal" />
                @empty
                    <x-empty-state class="col-span-full" icon="calendar" :title="__('Tidak ada slot untuk tanggal ini.')" description="Lapangan mungkin tutup di hari ini. Coba tanggal lain." />
                @endforelse
            </div>

            @guest
                <div class="mt-8 flex flex-col items-start justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-5 sm:flex-row sm:items-center">
                    <p class="text-sm font-semibold text-brand-900">Masuk dulu supaya bisa langsung memesan slot yang kosong.</p>
                    <a href="{{ route('login') }}" class="btn-primary">Masuk</a>
                </div>
            @endguest
        @endif
    </div>
</x-app-layout>
