<?php

namespace App\Domain\Payment;

use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransGateway implements PaymentGatewayInterface
{
    public function buatPembayaran(Payment $payment): GatewayPayment
    {
        $user = $payment->booking->user;

        try {
            $response = Http::withBasicAuth((string) config('midtrans.server_key'), '')
                ->post(config('midtrans.base_url').'/snap/v1/transactions', [
                    'transaction_details' => [
                        'order_id' => $payment->order_id,
                        'gross_amount' => $payment->jumlah,
                    ],
                    'expiry_seconds' => 1800,
                    'customer_details' => [
                        'first_name' => $user->nama,
                        'email' => $user->email,
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke Midtrans: '.$e->getMessage(), 0, $e);
        }

        $body = $response->json();

        if (! $response->successful() || ! is_array($body) || ! isset($body['redirect_url'])) {
            throw new RuntimeException('Midtrans menolak pembuatan transaksi: '.(string) $response->body());
        }

        return new GatewayPayment((string) $payment->order_id, (string) $body['redirect_url']);
    }
}
