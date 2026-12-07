<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Booking\BookingStateMachine;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Services\BookingNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function index(): View
    {
        $payments = Payment::whereHas('booking', function ($query): void {
            // Menunggu pembayaran ikut tampil: pelanggan membayar lewat WhatsApp.
            $query->whereIn('status', [BookingStatus::MenungguVerifikasi, BookingStatus::MenungguPembayaran]);
        })
            ->with(['booking.user', 'booking.field'])
            ->latest('id')
            ->get();

        return view('admin.pembayaran.index', ['payments' => $payments]);
    }

    public function setujui(Request $request, Payment $payment): RedirectResponse
    {
        $booking = $payment->booking;
        abort_unless(in_array($booking->status, [BookingStatus::MenungguVerifikasi, BookingStatus::MenungguPembayaran], true), 403);

        BookingStateMachine::transisi($booking, BookingStatus::Dikonfirmasi, 'admin', $request->user()?->id);
        $payment->update([
            'status' => PaymentStatus::Lunas,
            'verified_by' => $request->user()?->id,
            'verified_at' => now(),
        ]);

        ActivityLog::record($request->user()?->id, 'pembayaran.verifikasi', [
            'payment_id' => $payment->id,
            'kode_booking' => $booking->kode_booking,
            'keputusan' => 'setujui',
        ]);

        BookingNotifier::kirim($booking, 'dikonfirmasi');

        $request->session()->flash('sukses', 'Pembayaran booking '.$booking->kode_booking.' disetujui.');

        return redirect()->route('admin.pembayaran.index');
    }

    public function tolak(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => 'required|string|max:500',
        ]);

        $booking = $payment->booking;
        abort_unless($booking->status === BookingStatus::MenungguVerifikasi, 403);

        BookingStateMachine::transisi($booking, BookingStatus::Ditolak, 'admin', $request->user()?->id, $validated['alasan']);
        $payment->update([
            'status' => PaymentStatus::Ditolak,
            'catatan' => $validated['alasan'],
        ]);

        ActivityLog::record($request->user()?->id, 'pembayaran.verifikasi', [
            'payment_id' => $payment->id,
            'kode_booking' => $booking->kode_booking,
            'keputusan' => 'tolak',
            'alasan' => $validated['alasan'],
        ]);

        BookingNotifier::kirim($booking, 'ditolak');

        $request->session()->flash('sukses', 'Pembayaran booking '.$booking->kode_booking.' ditolak. Slot kembali tersedia.');

        return redirect()->route('admin.pembayaran.index');
    }
}
