<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AktifStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Payment;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        $stats = [
            'booking' => Booking::query()->count(),
            'verifikasi' => Payment::query()->where('status', PaymentStatus::MenungguVerifikasi)->count(),
            'dikonfirmasi' => Booking::query()->where('status', BookingStatus::Dikonfirmasi)->count(),
            'lapangan' => Field::query()->where('status', AktifStatus::Aktif)->count(),
            'pendapatan' => (int) Payment::query()->where('status', PaymentStatus::Lunas)->sum('jumlah'),
        ];

        $recentBookings = Booking::query()
            ->with(['user', 'field'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentBookings' => $recentBookings,
        ]);
    }
}
