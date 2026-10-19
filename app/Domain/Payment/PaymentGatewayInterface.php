<?php

namespace App\Domain\Payment;

use App\Models\Payment;

interface PaymentGatewayInterface
{
    public function buatPembayaran(Payment $payment): GatewayPayment;
}
