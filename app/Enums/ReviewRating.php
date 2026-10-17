<?php

namespace App\Enums;

enum ReviewRating: int
{
    case Satu = 1;
    case Dua = 2;
    case Tiga = 3;
    case Empat = 4;
    case Lima = 5;

    public function label(): string
    {
        return (string) $this->value;
    }
}
