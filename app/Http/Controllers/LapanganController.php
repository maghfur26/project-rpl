<?php

namespace App\Http\Controllers;

use App\Enums\AktifStatus;
use App\Models\Field;
use Illuminate\View\View;

class LapanganController extends Controller
{
    public function index(): View
    {
        $fields = Field::where('status', AktifStatus::Aktif)->orderBy('nama')->get();

        return view('pelanggan.lapangan', compact('fields'));
    }

    public function show(int $id): View
    {
        $field = Field::where('status', AktifStatus::Aktif)->findOrFail($id);

        return view('pelanggan.lapangan-detail', compact('field'));
    }
}
