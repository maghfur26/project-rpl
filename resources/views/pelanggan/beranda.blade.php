<x-app-layout>
    <x-slot name="title">Booking lapangan futsal online</x-slot>

    {{-- ============ HERO ============ --}}
    <section class="surface-pitch">
        <div class="pitch-lines" aria-hidden="true"></div>
        <div class="absolute -right-32 top-10 h-96 w-96 rounded-full bg-accent/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 pb-28 pt-14 sm:px-6 sm:pt-20 lg:grid-cols-[1.1fr_0.9fr] lg:px-8 lg:pb-36">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 py-1 pe-3 ps-1 text-xs font-bold text-slate-200 backdrop-blur">
                    <span class="rounded-full bg-accent px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-pitch-950">24/7</span>
                    Booking online, konfirmasi instan
                </p>

                <h1 class="mt-6 font-display text-6xl font-extrabold uppercase leading-[0.9] tracking-tight text-white sm:text-7xl lg:text-8xl">
                    Main bola,<br>
                    <span class="text-accent">bukan urus</span><br>
                    jadwal.
                </h1>

                <p class="mt-6 max-w-xl text-lg text-slate-300">
                    Cek slot kosong secara real-time, kunci jam mainmu dalam hitungan detik, dan bayar dari mana saja. Tanpa telepon, tanpa antre.
                </p>

                {{-- Pencari jadwal cepat --}}
                <form method="GET" action="{{ route('jadwal.show') }}" class="mt-8 grid max-w-xl gap-2 rounded-2xl border border-white/10 bg-white/[0.06] p-2 backdrop-blur sm:grid-cols-[1fr_auto_auto]">
                    <label class="sr-only" for="cari-lapangan">Lapangan</label>
                    <select id="cari-lapangan" name="field" class="rounded-xl border-0 bg-white px-4 py-3 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-accent">
                        @foreach ($fields as $opsi)
                            <option value="{{ $opsi->id }}">{{ $opsi->nama }} · {{ $opsi->jenis_lantai }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="cari-tanggal">Tanggal</label>
                    <input id="cari-tanggal" type="date" name="tanggal" value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" class="rounded-xl border-0 bg-white px-4 py-3 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-accent" />
                    <button type="submit" class="btn-lime py-3">
                        Cari slot
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>
                    </button>
                </form>

                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-300">
                    <span class="inline-flex items-center gap-2"><svg class="h-4 w-4 text-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg>Anti bentrok jadwal</span>
                    <span class="inline-flex items-center gap-2"><svg class="h-4 w-4 text-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg>Bayar mudah via WhatsApp</span>
                    <span class="inline-flex items-center gap-2"><svg class="h-4 w-4 text-accent" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg>Notifikasi status</span>
                </div>
            </div>

            {{-- Visual: kartu lapangan dengan label slot yang melayang --}}
            <div class="relative mx-auto hidden w-full max-w-lg sm:block">
                <div class="absolute inset-6 rounded-[2rem] bg-accent/20 blur-3xl" aria-hidden="true"></div>
                <div class="relative rotate-2 overflow-hidden rounded-[2rem] border border-white/15 shadow-2xl shadow-black/40">
                    <div class="aspect-[16/11]">
                        <x-pitch-art :jenis="$fields->first()?->jenis_lantai ?? 'sintetis'" />
                    </div>
                    <div class="flex items-center justify-between gap-4 bg-pitch-950/95 px-5 py-4">
                        <div>
                            <p class="text-xs font-semibold text-slate-400">Lapangan populer</p>
                            <p class="font-display text-2xl font-bold uppercase text-white">{{ $fields->first()?->nama ?? 'Lapangan 1' }}</p>
                        </div>
                        <span class="rounded-lg bg-accent px-3 py-1.5 text-xs font-extrabold text-pitch-950">Booking</span>
                    </div>
                </div>

                <div class="absolute -left-6 top-10 -rotate-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-xl">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Slot tersedia</p>
                    <p class="font-display text-2xl font-bold text-slate-900">19.00–20.00</p>
                    <p class="text-xs font-bold text-brand-600">● Siap dipesan</p>
                </div>
                <div class="absolute -bottom-6 right-4 rotate-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-xl">
                    <p class="flex items-center gap-2 text-sm font-bold text-slate-900">
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-100 text-brand-700">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd" /></svg>
                        </span>
                        Booking dikonfirmasi
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ANGKA ============ --}}
    <section class="relative z-10 mx-auto -mt-16 max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="card grid grid-cols-2 divide-slate-100 overflow-hidden lg:grid-cols-4 lg:divide-x">
            @foreach ([
                [$fields->count(), 'Lapangan aktif'],
                ['24/7', 'Booking online'],
                ['60', 'Menit per slot'],
                ['0', 'Jadwal bentrok'],
            ] as [$angka, $label])
                <div class="px-6 py-6 text-center">
                    <p class="stat-value text-brand-700">{{ $angka }}</p>
                    <p class="mt-1 text-sm font-semibold text-slate-500">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ CARA BOOKING ============ --}}
    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="eyebrow"><span class="h-px w-8 bg-brand-600" aria-hidden="true"></span>Cara booking</p>
            <h2 class="section-title mt-3">Tiga langkah, langsung kick-off</h2>
        </div>

        <div class="mt-10 grid gap-5 md:grid-cols-3">
            @foreach ([
                ['01', 'Pilih lapangan & jam', 'Lihat slot kosong per tanggal secara real-time, lengkap dengan harga tiap jamnya.', 'M3 4h18v18H3zM16 2v4M8 2v4M3 10h18'],
                ['02', 'Bayar via WhatsApp', 'Chat admin lewat WhatsApp — detail booking terisi otomatis, tinggal ikuti instruksinya.', 'M2 6h20v12H2zM2 10h20M6 15h4'],
                ['03', 'Datang & main', 'Status booking dikonfirmasi dan dikabari lewat notifikasi. Tinggal datang tepat waktu.', 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 5 4 3-1.5 5h-5L8 10Z'],
            ] as [$nomor, $judul, $isi, $ikon])
                <div class="card group relative overflow-hidden p-7 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-900/10">
                    <span class="absolute -right-3 -top-6 font-display text-8xl font-extrabold text-slate-100 transition group-hover:text-brand-50" aria-hidden="true">{{ $nomor }}</span>
                    <span class="relative grid h-12 w-12 place-items-center rounded-2xl bg-pitch-900 text-accent">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}" /></svg>
                    </span>
                    <h3 class="relative mt-5 font-display text-2xl text-slate-900">{{ $judul }}</h3>
                    <p class="relative mt-2 text-sm leading-relaxed text-slate-600">{{ $isi }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ LAPANGAN ============ --}}
    <section class="border-y border-slate-200/70 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow"><span class="h-px w-8 bg-brand-600" aria-hidden="true"></span>Lapangan</p>
                    <h2 class="section-title mt-3">{{ __('Lapangan Tersedia') }}</h2>
                    <p class="mt-2 text-slate-600">Pilih lapangan favoritmu dan cek slot yang masih kosong.</p>
                </div>
                <a href="{{ route('lapangan.index') }}" class="btn-secondary">Lihat semua lapangan</a>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($fields as $lapangan)
                    <x-lapangan-card :lapangan="$lapangan" />
                @empty
                    <x-empty-state class="col-span-full" :title="__('Belum ada lapangan aktif')" description="Lapangan yang dibuka admin akan tampil di sini." />
                @endforelse
            </div>
        </div>
    </section>

    {{-- ============ CTA ============ --}}
    <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
        <div class="surface-pitch rounded-[2rem] px-8 py-12 sm:px-12 sm:py-14">
            <div class="pitch-lines opacity-70" aria-hidden="true"></div>
            <div class="flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                <div>
                    <h2 class="font-display text-5xl font-extrabold uppercase leading-none text-white sm:text-6xl">Siap main <span class="text-accent">malam ini?</span></h2>
                    <p class="mt-3 max-w-xl text-slate-300">Slot jam favorit cepat habis. Cek jadwal hari ini dan kunci lapanganmu sekarang.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('jadwal.show') }}" class="btn-lime px-6 py-3">{{ __('Cek Jadwal Sekarang') }}</a>
                    @guest
                        <a href="{{ route('register') }}" class="btn-outline-light px-6 py-3">Buat akun</a>
                    @endguest
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
