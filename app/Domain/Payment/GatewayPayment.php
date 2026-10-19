<?php

namespace App\Domain\Payment;

final readonly class GatewayPayment
{
    public function __construct(
        public string $orderId,
        public string $redirectUrl,
    ) {}
}
