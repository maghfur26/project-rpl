{{--
    Header halaman bergaya lapangan malam: eyebrow, judul, deskripsi, serta
    slot opsional `actions` (tombol di kanan) dan `back` (tautan kembali).
--}}
@props(['title', 'eyebrow' => null, 'description' => null])

<section class="surface-pitch">
    <div class="pitch-lines opacity-60" aria-hidden="true"></div>
    <div class="mx-auto max-w-7xl px-4 pb-12 pt-10 sm:px-6 sm:pb-14 sm:pt-12 lg:px-8">
        @isset($back)
            <div class="mb-5 text-sm font-semibold text-brand-200">{{ $back }}</div>
        @endisset

        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                @if ($eyebrow)
                    <p class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-[0.25em] text-accent">
                        <span class="h-px w-8 bg-accent" aria-hidden="true"></span>{{ $eyebrow }}
                    </p>
                @endif
                <h1 class="mt-3 font-display text-4xl font-bold uppercase leading-none tracking-wide text-white sm:text-6xl">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-4 max-w-2xl text-base text-slate-300 sm:text-lg">{{ $description }}</p>
                @endif
                {{ $slot }}
            </div>

            @isset($actions)
                <div class="flex flex-wrap gap-3">{{ $actions }}</div>
            @endisset
        </div>
    </div>
</section>
