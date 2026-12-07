@php
    /** @var \App\Models\Field $field */
    $statusSekarang = old('status', $field->status?->value);
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="nama" class="field-label">Nama Lapangan</label>
            <input id="nama" name="nama" type="text" value="{{ old('nama', $field->nama) }}" required maxlength="100" class="field-input mt-1.5" placeholder="Contoh: Lapangan A">
            <x-input-error :messages="$errors->get('nama')" class="mt-1.5" />
        </div>

        <div>
            <label for="jenis_lantai" class="field-label">Jenis Lantai</label>
            <input id="jenis_lantai" name="jenis_lantai" type="text" value="{{ old('jenis_lantai', $field->jenis_lantai) }}" required maxlength="50" class="field-input mt-1.5" placeholder="Contoh: Rumput Sintetis">
            <x-input-error :messages="$errors->get('jenis_lantai')" class="mt-1.5" />
        </div>
    </div>

    <div>
        <label for="deskripsi" class="field-label">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="4" required class="field-input mt-1.5" placeholder="Jelaskan fasilitas dan keunggulan lapangan...">{{ old('deskripsi', $field->deskripsi) }}</textarea>
        <x-input-error :messages="$errors->get('deskripsi')" class="mt-1.5" />
    </div>

    <div>
        <label for="harga_per_jam" class="field-label">Harga per Jam</label>
        <div class="relative mt-1.5">
            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-12 place-items-center text-sm font-semibold text-slate-500">Rp</span>
            <input id="harga_per_jam" name="harga_per_jam" type="number" min="0" step="1000" value="{{ old('harga_per_jam', $hargaPerJam ?? 0) }}" required class="field-input pl-12" placeholder="100000">
        </div>
        <p class="mt-1.5 text-xs text-slate-500">Harga ini berlaku untuk hari kerja dan akhir pekan.</p>
        <x-input-error :messages="$errors->get('harga_per_jam')" class="mt-1.5" />
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="status" class="field-label">Status</label>
            <select id="status" name="status" class="field-input mt-1.5">
                <option value="aktif" @selected($statusSekarang === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($statusSekarang === 'nonaktif')>Nonaktif</option>
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
        </div>

        <div>
            <label for="foto" class="field-label">Foto Lapangan</label>
            <input id="foto" name="foto" type="file" accept="image/*" class="mt-1.5 block w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-sm text-slate-600 shadow-sm file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:border-brand-500 focus:outline-none focus:ring-brand-500">
            <p class="mt-1.5 text-xs text-slate-500">Format gambar, maksimal 2 MB. Kosongkan jika tidak ingin mengubah foto.</p>
            <x-input-error :messages="$errors->get('foto')" class="mt-1.5" />
        </div>
    </div>

    @if ($field->foto)
        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
            <img src="{{ asset('storage/'.$field->foto) }}" alt="{{ $field->nama }}" class="h-16 w-24 rounded-lg object-cover">
            <div class="text-sm text-slate-600">
                <p class="font-semibold text-slate-800">Foto saat ini</p>
                <p class="text-xs">Unggah foto baru untuk menggantinya.</p>
            </div>
        </div>
    @endif
</div>

<div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
    <a href="{{ route('admin.lapangan.index') }}" class="btn-secondary">{{ __('Batal') }}</a>
    <button type="submit" class="btn-primary">{{ $submitLabel ?? __('Simpan') }}</button>
</div>
