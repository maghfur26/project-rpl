<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AktifStatus;
use App\Enums\DayType;
use App\Http\Controllers\Controller;
use App\Models\Field;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LapanganController extends Controller
{
    /**
     * Display a listing of the fields.
     */
    public function index(): View
    {
        $fields = Field::query()
            ->with('pricing')
            ->withCount('bookings')
            ->orderBy('nama')
            ->get();

        return view('admin.lapangan.index', ['fields' => $fields]);
    }

    /**
     * Show the form for creating a new field.
     */
    public function create(): View
    {
        return view('admin.lapangan.create', [
            'field' => new Field(['status' => AktifStatus::Aktif]),
            'hargaPerJam' => old('harga_per_jam', '100000'),
        ]);
    }

    /**
     * Store a newly created field.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $harga = (int) $data['harga_per_jam'];
        unset($data['harga_per_jam']);

        $data['foto'] = $this->simpanFoto($request);

        $field = Field::query()->create($data);
        $this->syncHarga($field, $harga);

        return redirect()
            ->route('admin.lapangan.index')
            ->with('sukses', 'Lapangan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the given field.
     */
    public function edit(Field $field): View
    {
        return view('admin.lapangan.edit', [
            'field' => $field,
            'hargaPerJam' => old('harga_per_jam', (string) ($this->hargaSaatIni($field) ?? 0)),
        ]);
    }

    /**
     * Update the given field.
     */
    public function update(Request $request, Field $field): RedirectResponse
    {
        $data = $this->validated($request);
        $harga = (int) $data['harga_per_jam'];
        unset($data['harga_per_jam']);

        $hargaLama = $this->hargaSaatIni($field);

        $foto = $this->simpanFoto($request);
        if ($foto !== null) {
            if ($field->foto !== null) {
                Storage::disk('public')->delete($field->foto);
            }
            $data['foto'] = $foto;
        }

        $field->update($data);

        if ($hargaLama === null || $hargaLama !== $harga) {
            $this->syncHarga($field, $harga);
        }

        return redirect()
            ->route('admin.lapangan.index')
            ->with('sukses', 'Lapangan berhasil diperbarui.');
    }

    /**
     * Remove the given field.
     */
    public function destroy(Field $field): RedirectResponse
    {
        if ($field->bookings()->exists()) {
            return redirect()
                ->route('admin.lapangan.index')
                ->with('gagal', 'Lapangan tidak dapat dihapus karena sudah memiliki booking.');
        }

        if ($field->foto !== null) {
            Storage::disk('public')->delete($field->foto);
        }

        $field->delete();

        return redirect()
            ->route('admin.lapangan.index')
            ->with('sukses', 'Lapangan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_lantai' => ['required', 'string', 'max:50'],
            'deskripsi' => ['required', 'string'],
            'status' => ['required', Rule::enum(AktifStatus::class)],
            'foto' => ['nullable', 'image', 'max:2048'],
            'harga_per_jam' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);
    }

    private function hargaSaatIni(Field $field): ?int
    {
        $harga = $field->pricing()
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->value('harga_per_jam');

        return $harga === null ? null : (int) $harga;
    }

    private function syncHarga(Field $field, int $harga): void
    {
        $field->pricing()->delete();

        foreach ([DayType::Kerja, DayType::AkhirPekan] as $tipe) {
            $field->pricing()->create([
                'tipe_hari' => $tipe,
                'jam_mulai' => '00:00',
                'jam_selesai' => '23:59',
                'harga_per_jam' => $harga,
            ]);
        }
    }

    private function simpanFoto(Request $request): ?string
    {
        $foto = $request->file('foto');

        if (! $foto instanceof UploadedFile) {
            return null;
        }

        $path = $foto->store('lapangan', 'public');

        return $path === false ? null : $path;
    }
}
