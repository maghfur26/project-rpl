@php
    $hariList = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-brand-600">Jadwal</p>
                <h2 class="mt-1 font-display text-3xl tracking-wide text-slate-900 sm:text-4xl">{{ __('Kelola Jadwal') }}</h2>
                <p class="mt-2 text-slate-600">Atur jam operasional mingguan dan blokir slot tertentu.</p>
            </div>

            @if ($fields->isNotEmpty())
                <form method="GET" action="{{ route('admin.jadwal.index') }}" class="flex items-end gap-2">
                    <div>
                        <label for="field" class="field-label text-xs">Pilih Lapangan</label>
                        <select id="field" name="field" onchange="this.form.submit()" class="field-input mt-1 w-56 py-2">
                            @foreach ($fields as $opsi)
                                <option value="{{ $opsi->id }}" @selected($field?->id === $opsi->id)>{{ $opsi->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <noscript><button type="submit" class="btn-secondary py-2">Pilih</button></noscript>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('sukses') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($field === null)
            <div class="card p-12 text-center">
                <h3 class="font-display text-2xl tracking-wide text-slate-900">Belum ada lapangan</h3>
                <p class="mt-1 text-slate-500">Tambahkan lapangan terlebih dahulu untuk mengatur jadwal.</p>
                <a href="{{ route('admin.lapangan.create') }}" class="btn-primary mt-5">{{ __('Tambah Lapangan') }}</a>
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="flex flex-col gap-1 border-b border-slate-100 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="font-display text-2xl tracking-wide text-slate-900">Jam Operasional</h3>
                        <p class="text-sm text-slate-500">{{ $field->nama }} &middot; kosongkan kedua kolom jika tutup pada hari tersebut.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.jadwal.jam', $field) }}">
                    @csrf
                    @method('PUT')

                    <div class="divide-y divide-slate-100">
                        @foreach ($hariList as $hari => $namaHari)
                            @php
                                $operasional = $operatingHours->get($hari);
                                $buka = old('jam.'.$hari.'.buka', $operasional?->jam_buka ? substr((string) $operasional->jam_buka, 0, 5) : '');
                                $tutup = old('jam.'.$hari.'.tutup', $operasional?->jam_tutup ? substr((string) $operasional->jam_tutup, 0, 5) : '');
                            @endphp

                            <div class="grid grid-cols-1 items-center gap-3 px-5 py-3 sm:grid-cols-[140px_1fr_1fr]">
                                <p class="font-semibold text-slate-800">{{ $namaHari }}</p>

                                <div>
                                    <label for="buka-{{ $hari }}" class="text-xs font-medium text-slate-500">Jam Buka</label>
                                    <input id="buka-{{ $hari }}" type="time" name="jam[{{ $hari }}][buka]" value="{{ $buka }}" class="field-input mt-1 py-2">
                                </div>

                                <div>
                                    <label for="tutup-{{ $hari }}" class="text-xs font-medium text-slate-500">Jam Tutup</label>
                                    <input id="tutup-{{ $hari }}" type="time" name="jam[{{ $hari }}][tutup]" value="{{ $tutup }}" class="field-input mt-1 py-2">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-end border-t border-slate-100 bg-slate-50 px-5 py-4">
                        <button type="submit" class="btn-primary">{{ __('Simpan Jam Operasional') }}</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[380px_1fr]">
                <div class="card h-fit p-5 sm:p-6">
                    <h3 class="font-display text-2xl tracking-wide text-slate-900">Blokir Slot</h3>
                    <p class="mt-1 text-sm text-slate-500">Tutup slot tertentu, misalnya untuk perawatan lapangan.</p>

                    <form method="POST" action="{{ route('admin.jadwal.blokir.store', $field) }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label for="tanggal" class="field-label">Tanggal</label>
                            <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal') }}" required class="field-input mt-1.5">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="jam_mulai" class="field-label">Mulai</label>
                                <input id="jam_mulai" type="time" name="jam_mulai" value="{{ old('jam_mulai') }}" required class="field-input mt-1.5">
                            </div>
                            <div>
                                <label for="jam_selesai" class="field-label">Selesai</label>
                                <input id="jam_selesai" type="time" name="jam_selesai" value="{{ old('jam_selesai') }}" required class="field-input mt-1.5">
                            </div>
                        </div>

                        <div>
                            <label for="alasan" class="field-label">Alasan</label>
                            <input id="alasan" type="text" name="alasan" value="{{ old('alasan') }}" required maxlength="255" class="field-input mt-1.5" placeholder="Contoh: Perawatan rumput">
                        </div>

                        <button type="submit" class="btn-primary w-full">{{ __('Blokir Slot') }}</button>
                    </form>
                </div>

                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-5 py-4">
                        <h3 class="font-display text-2xl tracking-wide text-slate-900">Slot Diblokir</h3>
                        <span class="badge bg-slate-200 text-slate-700">{{ $blockedSlots->count() }}</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-white text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Tanggal</th>
                                    <th scope="col" class="px-5 py-3">Jam</th>
                                    <th scope="col" class="px-5 py-3">Alasan</th>
                                    <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($blockedSlots as $slot)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-800">
                                            {{ \Carbon\Carbon::parse($slot->tanggal)->translatedFormat('d M Y') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                            {{ substr((string) $slot->jam_mulai, 0, 5) }}&ndash;{{ substr((string) $slot->jam_selesai, 0, 5) }}
                                        </td>
                                        <td class="px-5 py-4 text-slate-600">{{ $slot->alasan }}</td>
                                        <td class="px-5 py-4 text-right">
                                            <form method="POST" action="{{ route('admin.jadwal.blokir.destroy', $slot) }}" onsubmit="return confirm('Hapus blokir slot ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-rose-600 transition hover:bg-rose-50">
                                                    {{ __('Hapus') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-10 text-center text-slate-500">
                                            Belum ada slot yang diblokir untuk lapangan ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
