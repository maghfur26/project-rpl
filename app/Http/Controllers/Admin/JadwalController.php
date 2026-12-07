<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedSlot;
use App\Models\Field;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JadwalController extends Controller
{
    /**
     * Show the schedule management page for the selected field.
     */
    public function index(Request $request): View
    {
        $fields = Field::query()->orderBy('nama')->get();

        $fieldId = $request->query('field');
        $field = is_string($fieldId) && preg_match('/^\d+$/', $fieldId)
            ? $fields->firstWhere('id', (int) $fieldId)
            : null;

        $field ??= $fields->first();

        $operatingHours = $field !== null
            ? $field->operatingHours()->get()->keyBy('hari')
            : collect();

        $blockedSlots = $field !== null
            ? $field->blockedSlots()->orderByDesc('tanggal')->orderBy('jam_mulai')->get()
            : collect();

        return view('admin.jadwal.index', [
            'fields' => $fields,
            'field' => $field,
            'operatingHours' => $operatingHours,
            'blockedSlots' => $blockedSlots,
        ]);
    }

    /**
     * Update the weekly operating hours for the given field.
     */
    public function updateJam(Request $request, Field $field): RedirectResponse
    {
        $data = $request->validate([
            'jam' => ['required', 'array'],
            'jam.*.buka' => ['nullable', 'date_format:H:i'],
            'jam.*.tutup' => ['nullable', 'date_format:H:i'],
        ]);

        /** @var array<int|string, array{buka?: string|null, tutup?: string|null}> $jam */
        $jam = $data['jam'];

        /** @var array<int, array{jam_buka: string|null, jam_tutup: string|null}> $normalisasi */
        $normalisasi = [];

        foreach (range(1, 7) as $hari) {
            $buka = $jam[$hari]['buka'] ?? null;
            $tutup = $jam[$hari]['tutup'] ?? null;

            if (($buka === null) !== ($tutup === null)) {
                throw ValidationException::withMessages([
                    'jam' => 'Jam buka dan jam tutup harus diisi bersamaan.',
                ]);
            }

            if ($buka !== null && $tutup !== null && $tutup <= $buka) {
                throw ValidationException::withMessages([
                    'jam' => 'Jam tutup harus lebih besar dari jam buka.',
                ]);
            }

            $normalisasi[$hari] = ['jam_buka' => $buka, 'jam_tutup' => $tutup];
        }

        foreach ($normalisasi as $hari => $nilai) {
            $field->operatingHours()->updateOrCreate(
                ['hari' => $hari],
                $nilai,
            );
        }

        return redirect()
            ->route('admin.jadwal.index', ['field' => $field->id])
            ->with('sukses', 'Jam operasional berhasil disimpan.');
    }

    /**
     * Block a time slot for the given field.
     */
    public function storeBlokir(Request $request, Field $field): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'alasan' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        abort_if($user === null, 403);

        $field->blockedSlots()->create([
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'alasan' => $data['alasan'],
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('admin.jadwal.index', ['field' => $field->id])
            ->with('sukses', 'Slot berhasil diblokir.');
    }

    /**
     * Remove a blocked slot.
     */
    public function destroyBlokir(BlockedSlot $blockedSlot): RedirectResponse
    {
        $fieldId = $blockedSlot->field_id;
        $blockedSlot->delete();

        return redirect()
            ->route('admin.jadwal.index', ['field' => $fieldId])
            ->with('sukses', 'Blokir slot berhasil dihapus.');
    }
}
