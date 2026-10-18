<?php

namespace App\Console\Commands;

use App\Domain\Booking\ExpiryService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Mengubah status booking yang melewati batas pembayaran menjadi kedaluwarsa';

    public function handle(ExpiryService $expiryService): int
    {
        $jumlah = $expiryService->kedaluwarsakan();

        $this->info("{$jumlah} booking kedaluwarsa.");

        return self::SUCCESS;
    }
}
