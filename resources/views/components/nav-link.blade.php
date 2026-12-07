@props(['active'])

@php
$classes = ($active ?? false)
            ? 'relative inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-sm font-bold text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent transition duration-150'
            : 'relative inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-slate-300 hover:bg-white/5 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-accent transition duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
