<?php

namespace App\Http\Controllers;

use App\Enums\AktifStatus;
use App\Models\Field;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $fields = Field::where('status', AktifStatus::Aktif)->orderBy('nama')->get();

        return view('pelanggan.beranda', compact('fields'));
    }
}
