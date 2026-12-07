<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Kelola Lapangan') }}</h2>
                <p class="mt-2 text-slate-600">Tambah, ubah, dan atur status lapangan yang tersedia.</p>
            </div>
            <a href="{{ route('admin.lapangan.create') }}" class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                {{ __('Tambah Lapangan') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-10 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('sukses') }}
            </div>
        @endif

        @if (session('gagal'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                {{ session('gagal') }}
            </div>
        @endif

        @if ($fields->isEmpty())
            <div class="card p-12 text-center">
                <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                </div>
                <h3 class="mt-4 font-display text-2xl tracking-wide text-slate-900">Belum ada lapangan</h3>
                <p class="mt-1 text-slate-500">Tambahkan lapangan pertama untuk mulai menerima booking.</p>
                <a href="{{ route('admin.lapangan.create') }}" class="btn-primary mt-5">{{ __('Tambah Lapangan') }}</a>
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3">Lapangan</th>
                                <th scope="col" class="px-5 py-3">Jenis Lantai</th>
                                <th scope="col" class="px-5 py-3">Harga / Jam</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3 text-center">Booking</th>
                                <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($fields as $field)
                                <tr class="transition hover:bg-slate-50/70">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                                @if ($field->foto)
                                                    <img src="{{ asset('storage/'.$field->foto) }}" alt="{{ $field->nama }}" class="h-full w-full object-cover" loading="lazy" />
                                                @else
                                                    <div class="grid h-full w-full place-items-center bg-gradient-to-br from-brand-500 to-brand-700 text-white/80">
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                            <path d="M13 2 3 14h7l-1 8 10-12h-7l1-8Z" />
                                                        </svg>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900">{{ $field->nama }}</p>
                                                <p class="mt-0.5 line-clamp-1 max-w-xs text-xs text-slate-500">{{ $field->deskripsi }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ $field->jenis_lantai }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @php $harga = $field->pricing->min('harga_per_jam'); @endphp
                                        @if ($harga)
                                            <span class="font-semibold text-slate-700">Rp{{ number_format($harga, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-slate-400">Belum diatur</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4"><x-status-badge :status="$field->status" /></td>
                                    <td class="px-5 py-4 text-center font-semibold text-slate-700">{{ number_format($field->bookings_count, 0, ',', '.') }}</td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.jadwal.index', ['field' => $field->id]) }}" class="btn-ghost px-3 py-1.5 text-xs">{{ __('Jadwal') }}</a>
                                            <a href="{{ route('admin.lapangan.edit', $field) }}" class="btn-secondary px-3 py-1.5 text-xs">{{ __('Edit') }}</a>
                                            <form method="POST" action="{{ route('admin.lapangan.destroy', $field) }}" onsubmit="return confirm('Hapus lapangan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-rose-600 transition hover:bg-rose-50">
                                                    {{ __('Hapus') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
