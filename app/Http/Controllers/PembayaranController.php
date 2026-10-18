<?php

namespace App\Http\Controllers;

use App\Domain\Booking\BookingStateMachine;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\UploadBuktiRequest;
use App\Models\ActivityLog;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        if ($booking->status !== BookingStatus::MenungguPembayaran) {
            abort(403);
        }

        return view('pelanggan.pembayaran', [
            'booking' => $booking,
        ]);
    }

    public function upload(UploadBuktiRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('view', $booking);

        if ($booking->status !== BookingStatus::MenungguPembayaran) {
            abort(403);
        }

        $file = $request->file('bukti');
        $path = $file->store('bukti', 'local');

        $payment = $booking->payments()->latest('id')->firstOrFail();
        $payment->update([
            'bukti_path' => $path,
            'status' => PaymentStatus::MenungguVerifikasi,
        ]);

        BookingStateMachine::transisi($booking, BookingStatus::MenungguVerifikasi, 'pelanggan', $request->user()->id);

        ActivityLog::record($request->user()->id, 'pembayaran.bukti', [
            'kode_booking' => $booking->kode_booking,
            'bukti_path' => $path,
        ]);

        $request->session()->flash('sukses', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');

        return redirect()->route('riwayat.show', $booking);
    }
}
