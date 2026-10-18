<?php

namespace App\Http\Controllers;

use App\Domain\Booking\SlotGrid;
use App\Enums\AktifStatus;
use App\Models\Field;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function show(Request $request): View
    {
        $fields = Field::where('status', AktifStatus::Aktif)->orderBy('id')->get();

        $fieldId = $request->query('field');
        $field = is_string($fieldId) && preg_match('/^\d+$/', $fieldId)
            ? ($fields->firstWhere('id', (int) $fieldId) ?? $fields->first())
            : $fields->first();

        $tanggal = $request->query('tanggal');
        if (! is_string($tanggal) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $slots = $field !== null ? SlotGrid::forField($field, $tanggal) : [];

        return view('pelanggan.jadwal', [
            'fields' => $fields,
            'field' => $field,
            'tanggal' => $tanggal,
            'slots' => $slots,
        ]);
    }
}
