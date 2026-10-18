<?php

namespace App\Domain\Booking;

use App\Enums\SlotStatus;

readonly class Slot
{
    public function __construct(
        public string $jamMulai,
        public string $jamSelesai,
        public int $harga,
        public SlotStatus $status,
        public bool $bisaDipilih,
    ) {}
}
