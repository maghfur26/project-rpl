<?php

namespace App\Domain\Payment;

class WebhookVerifier
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public static function sah(array $payload): bool
    {
        if (! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'], $payload['signature_key'])) {
            return false;
        }

        $harusnya = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key'));

        return hash_equals($harusnya, (string) $payload['signature_key']);
    }
}
