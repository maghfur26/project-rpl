<?php

namespace App\Http\Controllers;

use App\Domain\Booking\BookingStateMachine;
use App\Domain\Payment\WebhookVerifier;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\BookingNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MidtransCallbackController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();

        abort_unless(WebhookVerifier::sah($payload), 403);

        $payment = Payment::where('order_id', $payload['order_id'])->firstOrFail();

        if (in_array($payment->status, [PaymentStatus::Lunas, PaymentStatus::Ditolak, PaymentStatus::Dikembalikan], true)) {
            return response()->json(['ok' => true]);
        }

        $update = ['raw_response' => $payload];

        if (isset($payload['transaction_id']) && is_string($payload['transaction_id'])) {
            $update['transaction_id'] = $payload['transaction_id'];
        }

        if (isset($payload['payment_type']) && is_string($payload['payment_type'])) {
            $update['payment_type'] = $payload['payment_type'];
        }

        $status = $payload['transaction_status'] ?? null;
        $booking = $payment->booking;

        if ($status === 'settlement' || $status === 'paid') {
            $payment->update($update + [
                'status' => PaymentStatus::Lunas,
                'paid_at' => now(),
            ]);

            if ($booking->status === BookingStatus::MenungguPembayaran) {
                BookingStateMachine::transisi($booking, BookingStatus::Dikonfirmasi, 'sistem');
                BookingNotifier::kirim($booking, 'dikonfirmasi');
            }
        } elseif ($status === 'challenge') {
            $payment->update($update + ['status' => PaymentStatus::MenungguVerifikasi]);

            if ($booking->status === BookingStatus::MenungguPembayaran) {
                BookingStateMachine::transisi($booking, BookingStatus::MenungguVerifikasi, 'sistem');
            }
        } else {
            $payment->update($update);
        }

        return response()->json(['ok' => true]);
    }

    public function uji(Payment $payment): View
    {
        abort_unless((string) config('midtrans.server_key') === '', 404);

        return view('midtrans.uji', [
            'payment' => $payment,
            'tandaTangan' => hash('sha512', $payment->order_id.'200'.$payment->jumlah.config('midtrans.server_key')),
            'opsi' => [
                ['label' => 'Sukses', 'status' => 'settlement'],
                ['label' => 'Menunggu Verifikasi', 'status' => 'challenge'],
                ['label' => 'Batalkan', 'status' => 'cancel'],
            ],
        ]);
    }
}
