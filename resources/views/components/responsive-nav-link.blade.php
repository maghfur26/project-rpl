@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex w-full items-center justify-between rounded-xl bg-white/10 px-3 py-2.5 text-start text-base font-bold text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-accent transition duration-150'
            : 'flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-start text-base font-semibold text-slate-200 hover:bg-white/5 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-accent transition duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
