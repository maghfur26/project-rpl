<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function index(): View
    {
        $bookings = Auth::user()->bookings()->with('field')->latest('id')->get();

        return view('pelanggan.riwayat', compact('bookings'));
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        return view('pelanggan.riwayat-detail', [
            'booking' => $booking->load(['field', 'payments']),
        ]);
    }
}
