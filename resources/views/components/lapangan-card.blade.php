@props(['lapangan'])

@php
    $hargaMulai = $lapangan->pricing->min('harga_per_jam');
    $jamBuka = $lapangan->operatingHours->whereNotNull('jam_buka')->min('jam_buka');
    $jamTutup = $lapangan->operatingHours->whereNotNull('jam_tutup')->max('jam_tutup');
@endphp

<article {{ $attributes->merge(['class' => 'card card-hover group flex flex-col overflow-hidden']) }}>
    <a href="{{ route('lapangan.show', $lapangan->id) }}" class="relative block aspect-[16/10] overflow-hidden bg-pitch-900" aria-label="Detail {{ $lapangan->nama }}">
        @if ($lapangan->foto)
            <img src="{{ asset('storage/'.$lapangan->foto) }}" alt="{{ $lapangan->nama }}" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105" loading="lazy" />
        @else
            <x-pitch-art :jenis="$lapangan->jenis_lantai" class="absolute inset-0 h-full w-full transition duration-700 group-hover:scale-105" />
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-pitch-950/80 via-pitch-950/10 to-transparent"></div>

        <span class="badge absolute left-3 top-3 bg-white/95 capitalize text-slate-800 shadow-sm">{{ $lapangan->jenis_lantai }}</span>
        @if ($hargaMulai)
            <span class="absolute bottom-3 left-3 rounded-lg bg-accent px-2.5 py-1 text-xs font-extrabold text-pitch-950 shadow-sm">
                Mulai Rp{{ number_format($hargaMulai, 0, ',', '.') }}<span class="font-semibold">/jam</span>
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-2xl text-slate-900">{{ $lapangan->nama }}</h3>
        <p class="mt-1.5 line-clamp-2 flex-1 text-sm text-slate-600">{{ $lapangan->deskripsi }}</p>

        @if ($jamBuka && $jamTutup)
            <p class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                <svg class="h-4 w-4 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                Buka {{ substr($jamBuka, 0, 5) }}–{{ substr($jamTutup, 0, 5) }}
            </p>
        @endif

        <div class="mt-5 flex gap-2">
            <a href="{{ route('lapangan.show', $lapangan->id) }}" class="btn-secondary flex-1 px-3 py-2 text-xs">
                {{ __('Detail') }}
            </a>
            <a href="{{ route('jadwal.show', ['field' => $lapangan->id]) }}" class="btn-primary flex-1 px-3 py-2 text-xs">
                {{ __('Cek Jadwal') }}
                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>
            </a>
        </div>
    </div>
</article>
