<?php

namespace App\Domain\Payment;

use App\Models\Payment;

class FakeMidtransGateway implements PaymentGatewayInterface
{
    public function buatPembayaran(Payment $payment): GatewayPayment
    {
        return new GatewayPayment(
            (string) $payment->order_id,
            url('/midtrans/uji/'.$payment->id),
        );
    }
}
