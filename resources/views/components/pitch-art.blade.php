{{--
    Ilustrasi lapangan futsal tampak atas — dipakai saat lapangan belum punya
    foto. Warna permukaan mengikuti jenis lantai (rumput sintetis = hijau,
    vinyl = biru, interlock/parket = oranye) supaya tiap lapangan berbeda.
--}}
@props(['jenis' => null])

@php
    $jenisKecil = strtolower((string) $jenis);
    [$dari, $ke, $garis] = match (true) {
        str_contains($jenisKecil, 'vinyl') => ['#1E5AA8', '#123A70', '#E0F2FE'],
        str_contains($jenisKecil, 'interlock'), str_contains($jenisKecil, 'parket'), str_contains($jenisKecil, 'kayu') => ['#C2620E', '#7C3A0A', '#FFF7ED'],
        default => ['#16A85A', '#0B472C', '#ECFDF3'],
    };
    $id = 'pitch-'.\Illuminate\Support\Str::random(8);
@endphp

<svg {{ $attributes->merge(['class' => 'h-full w-full']) }} viewBox="0 0 400 250" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Ilustrasi lapangan {{ $jenis }}" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="{{ $id }}-bg" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $dari }}" />
            <stop offset="1" stop-color="{{ $ke }}" />
        </linearGradient>
        <pattern id="{{ $id }}-strip" width="50" height="250" patternUnits="userSpaceOnUse">
            <rect width="25" height="250" fill="#ffffff" fill-opacity="0.06" />
        </pattern>
        <radialGradient id="{{ $id }}-light" cx="0.75" cy="0" r="0.9">
            <stop offset="0" stop-color="#ffffff" stop-opacity="0.22" />
            <stop offset="1" stop-color="#ffffff" stop-opacity="0" />
        </radialGradient>
    </defs>

    <rect width="400" height="250" fill="url(#{{ $id }}-bg)" />
    <rect width="400" height="250" fill="url(#{{ $id }}-strip)" />

    <g fill="none" stroke="{{ $garis }}" stroke-opacity="0.85" stroke-width="2.5">
        <rect x="24" y="22" width="352" height="206" rx="4" />
        <line x1="200" y1="22" x2="200" y2="228" />
        <circle cx="200" cy="125" r="34" />
        {{-- Area penalti berbentuk D di kedua sisi --}}
        <path d="M24 70 h28 a55 55 0 0 1 0 110 h-28" />
        <path d="M376 70 h-28 a55 55 0 0 0 0 110 h28" />
        {{-- Gawang --}}
        <rect x="12" y="104" width="12" height="42" />
        <rect x="376" y="104" width="12" height="42" />
    </g>
    <g fill="{{ $garis }}" fill-opacity="0.9">
        <circle cx="200" cy="125" r="3" />
        <circle cx="88" cy="125" r="2.5" />
        <circle cx="312" cy="125" r="2.5" />
    </g>

    {{-- Bola --}}
    <g transform="translate(232 150)">
        <circle r="11" fill="#ffffff" />
        <path d="M0 -5 l4.8 3.5 -1.8 5.6 h-6 l-1.8 -5.6 Z" fill="#0F172A" />
        <path d="M0 -11 v6 M4.8 -1.5 l5.6 -2 M3 4.1 l3.5 4.8 M-3 4.1 l-3.5 4.8 M-4.8 -1.5 l-5.6 -2" stroke="#0F172A" stroke-width="1.2" />
    </g>

    <rect width="400" height="250" fill="url(#{{ $id }}-light)" />
</svg>
