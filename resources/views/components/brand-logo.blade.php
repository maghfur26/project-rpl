@props(['size' => 'md', 'tone' => 'dark'])

@php
    $mark = $size === 'lg' ? 'h-12 w-12 rounded-2xl' : 'h-9 w-9 rounded-xl';
    $text = $size === 'lg' ? 'text-3xl' : 'text-2xl';
    $word = $tone === 'light' ? 'text-white' : 'text-slate-900';
    $accent = $tone === 'light' ? 'text-accent' : 'text-brand-600';
@endphp

<a {{ $attributes->merge(['class' => 'group inline-flex items-center gap-2.5']) }} href="{{ route('beranda') }}">
    <span class="grid {{ $mark }} place-items-center bg-pitch-900 text-accent shadow-sm ring-1 ring-white/10 transition duration-200 group-hover:-rotate-6">
        {{-- Bola futsal --}}
        <svg class="h-3/5 w-3/5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9.5" />
            <path d="m12 7.5 3.6 2.6-1.4 4.3H9.8l-1.4-4.3Z" fill="currentColor" />
            <path d="M12 2.5v5M15.6 10.1l4.7-1.6M14.2 14.4l2.9 4M9.8 14.4l-2.9 4M8.4 10.1 3.7 8.5" />
        </svg>
    </span>
    <span class="font-display {{ $text }} font-extrabold uppercase leading-none tracking-wide {{ $word }}">
        Futsal<span class="{{ $accent }}">Book</span>
    </span>
</a>
