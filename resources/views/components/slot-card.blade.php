{{--
    Satu slot jam. Slot yang bisa dipilih seluruh kotaknya menjadi tautan
    (target klik besar); slot lain tampil redup dengan statusnya.
--}}
@props(['item', 'field', 'tanggal', 'terpilih' => false])

@php
    $key = $item->status->value;
    $redup = [
        'ditahan' => 'border-amber-200 bg-amber-50/70',
        'terpesan' => 'border-slate-200 bg-slate-100/80',
        'diblokir' => 'border-rose-200 bg-rose-50/70',
    ];
    $jam = $item->jamMulai.'–'.$item->jamSelesai;
    $harga = 'Rp'.number_format($item->harga, 0, ',', '.');
    $kelasPilih = $terpilih
        ? 'border-brand-600 bg-brand-50 shadow-lg shadow-brand-900/10 ring-2 ring-brand-600/20'
        : 'border-brand-200 bg-white';
@endphp

@if ($item->bisaDipilih)
    @auth
        <a @if ($terpilih) aria-current="true" @endif href="{{ route('booking.create', ['field' => $field->id, 'tanggal' => $tanggal, 'jam_mulai' => $item->jamMulai, 'jam_selesai' => $item->jamSelesai]) }}"
           class="group relative flex flex-col rounded-2xl border-2 {{ $kelasPilih }} p-3 sm:p-4 transition duration-200 hover:-translate-y-0.5 hover:border-brand-500 hover:shadow-lg hover:shadow-brand-900/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
    @else
        <a href="{{ route('login') }}"
           class="group relative flex flex-col rounded-2xl border-2 {{ $kelasPilih }} p-3 sm:p-4 transition duration-200 hover:-translate-y-0.5 hover:border-brand-500 hover:shadow-lg hover:shadow-brand-900/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
    @endauth
        <span class="flex items-center justify-between gap-2">
            <span class="font-display text-xl font-bold leading-none text-slate-900 sm:text-2xl">{{ $jam }}</span>
            <span class="h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-brand-100" aria-hidden="true"></span>
        </span>
        <span class="mt-2 text-sm font-bold text-brand-700">{{ $harga }}<span class="font-medium text-slate-500">/jam</span></span>
        <span class="mt-3 inline-flex items-center justify-between rounded-xl bg-brand-50 px-3 py-2 text-xs font-bold text-brand-700 transition group-hover:bg-brand-600 group-hover:text-white">
            @auth
                {{ $terpilih ? __('Terpilih') : __('Pilih slot') }}
            @else
                {{ __('Masuk untuk booking') }}
            @endauth
            <svg class="h-4 w-4 transition group-hover:translate-x-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.64l-3.22-3.22a.75.75 0 1 1 1.06-1.06l4.5 4.5a.75.75 0 0 1 0 1.06l-4.5 4.5a.75.75 0 1 1-1.06-1.06l3.22-3.22H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" /></svg>
        </span>
        <span class="sr-only">{{ __('Tersedia') }}</span>
    </a>
@else
    <div class="flex flex-col rounded-2xl border p-3 sm:p-4 {{ $redup[$key] ?? 'border-slate-200 bg-slate-50' }}" aria-disabled="true">
        <span class="flex items-start justify-between gap-2">
            <span class="font-display text-xl font-bold leading-none text-slate-400 sm:text-2xl line-through decoration-slate-300">{{ $jam }}</span>
            @if ($key === 'tersedia')
                <span class="badge bg-slate-200 text-slate-500">{{ __('Lewat') }}</span>
            @else
                <x-status-badge :status="$item->status" />
            @endif
        </span>
        <span class="mt-2 text-sm font-semibold text-slate-400">{{ $harga }}/jam</span>
        <span class="mt-3 block rounded-xl bg-white/70 py-2 text-center text-xs font-bold text-slate-400">
            {{ __('Tidak tersedia') }}
        </span>
    </div>
@endif
