<?php

namespace App\Services;

use App\Jobs\SendBookingNotification;
use App\Models\Booking;

class BookingNotifier
{
    public static function kirim(Booking $booking, string $peristiwa): void
    {
        SendBookingNotification::dispatch($booking->id, $peristiwa);
    }
}
