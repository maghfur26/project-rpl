<?php

namespace App\Domain\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingNotifier;
use Illuminate\Support\Facades\DB;

class ExpiryService
{
    public function kedaluwarsakan(): int
    {
        $jumlah = 0;

        $kandidat = Booking::query()
            ->where('status', BookingStatus::MenungguPembayaran)
            ->where('expired_at', '<=', now())
            ->orderBy('id')
            ->get();

        foreach ($kandidat as $booking) {
            $diproses = DB::transaction(function () use ($booking): bool {
                $segarkan = Booking::query()->whereKey($booking->id)->lockForUpdate()->first();

                if ($segarkan === null || $segarkan->status !== BookingStatus::MenungguPembayaran) {
                    return false;
                }

                BookingStateMachine::transisi($segarkan, BookingStatus::Kedaluwarsa, 'sistem');

                return true;
            });

            if ($diproses) {
                BookingNotifier::kirim($booking->fresh(), 'kedaluwarsa');
                $jumlah++;
            }
        }

        return $jumlah;
    }
}
