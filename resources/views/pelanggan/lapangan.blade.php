<x-app-layout>
    <x-slot name="title">Daftar lapangan</x-slot>

    @php
        $jenisList = $fields->pluck('jenis_lantai')->filter()->unique()->values();
    @endphp

    <x-page-header
        eyebrow="Lapangan"
        :title="__('Daftar Lapangan')"
        description="Semua lapangan aktif yang bisa kamu booking sekarang — pilih yang cocok dengan gaya mainmu."
    />

    <div x-data="{ jenis: 'semua' }" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($jenisList->count() > 1)
            <div class="-mx-4 mb-8 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" role="group" aria-label="Filter jenis lantai">
                <button type="button" class="chip" :class="jenis === 'semua' && 'chip-active'" @click="jenis = 'semua'" :aria-pressed="(jenis === 'semua').toString()">
                    Semua <span class="rounded-full bg-black/10 px-2 text-xs">{{ $fields->count() }}</span>
                </button>
                @foreach ($jenisList as $jenis)
                    <button type="button" class="chip capitalize" data-jenis="{{ $jenis }}" :class="jenis === $el.dataset.jenis && 'chip-active'" @click="jenis = $el.dataset.jenis" :aria-pressed="(jenis === $el.dataset.jenis).toString()">
                        {{ $jenis }} <span class="rounded-full bg-black/10 px-2 text-xs">{{ $fields->where('jenis_lantai', $jenis)->count() }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($fields as $lapangan)
                <x-lapangan-card :lapangan="$lapangan" data-jenis="{{ $lapangan->jenis_lantai }}" x-show="jenis === 'semua' || jenis === $el.dataset.jenis" x-transition.opacity />
            @empty
                <x-empty-state class="col-span-full" :title="__('Belum ada lapangan aktif')" description="Lapangan yang dibuka admin akan tampil di sini." />
            @endforelse
        </div>
    </div>
</x-app-layout>
