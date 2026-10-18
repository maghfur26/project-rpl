<?php

namespace App\Enums;

use DateTimeInterface;

enum DayType: string
{
    case Kerja = 'kerja';
    case AkhirPekan = 'akhir_pekan';

    public static function forDate(DateTimeInterface $tanggal): self
    {
        return match ((int) $tanggal->format('N')) {
            6, 7 => self::AkhirPekan,
            default => self::Kerja,
        };
    }
}
