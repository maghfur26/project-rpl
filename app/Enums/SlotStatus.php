<?php

namespace App\Enums;

enum SlotStatus: string
{
    case Tersedia = 'tersedia';
    case Ditahan = 'ditahan';
    case Terpesan = 'terpesan';
    case Diblokir = 'diblokir';
}
