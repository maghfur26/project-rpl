<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case ManualTransfer = 'manual_transfer';
    case Midtrans = 'midtrans';
}
