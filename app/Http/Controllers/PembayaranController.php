<?php

namespace App\Http\Controllers;

use App\Domain\Booking\BookingStateMachine;
use App\Domain\Payment\PaymentGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\UploadBuktiRequest;
use App\Models\ActivityLog;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

    public function midtrans(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('view', $booking);

        if ($booking->status !== BookingStatus::MenungguPembayaran) {
            abort(403);
        }

        $payment = $booking->payments()->latest('id')->firstOrFail();

        if ($payment->order_id === null) {
            $payment->update([
                'metode' => PaymentMethod::Midtrans,
                'order_id' => $booking->kode_booking.'-'.Str::upper(Str::random(6)),
            ]);
        }

        $hasil = app(PaymentGatewayInterface::class)->buatPembayaran($payment);

        ActivityLog::record($request->user()?->id, 'pembayaran.midtrans', [
            'payment_id' => $payment->id,
            'kode_booking' => $booking->kode_booking,
            'order_id' => $payment->order_id,
        ]);

        return redirect()->away($hasil->redirectUrl);
    }
}
