<?php

namespace App\Domain\Pricing;

use App\Enums\DayType;
use App\Exceptions\TarifTidakDitemukanException;
use App\Models\Field;
use App\Models\Pricing;
use DateTime;

class PricingCalculator
{
    /** @var array<int, Pricing> */
    private array $tarif;

    public function __construct(private readonly Field $field, private readonly string $tanggal)
    {
        $this->tarif = $field->pricing()
            ->where('tipe_hari', DayType::forDate(new DateTime($tanggal)))
            ->get()
            ->all();
    }

    public function hargaPerJam(string $jam): int
    {
        $harga = $this->cariHarga($jam);
        if ($harga === null) {
            throw $this->tidakDitemukan($jam);
        }

        return $harga;
    }

    public function total(string $jamMulai, string $jamSelesai): int
    {
        $total = 0;
        for ($menit = self::keMenit($jamMulai); $menit < self::keMenit($jamSelesai); $menit += 60) {
            $jam = sprintf('%02d:00', intdiv($menit, 60));
            $harga = $this->cariHarga($jam);
            if ($harga === null) {
                throw $this->tidakDitemukan($jam);
            }
            $total += $harga;
        }

        return $total;
    }

    private function cariHarga(string $jam): ?int
    {
        $menit = self::keMenit($jam);

        foreach ($this->tarif as $tarif) {
            if (self::keMenit((string) $tarif->jam_mulai) <= $menit && $menit < self::keMenit((string) $tarif->jam_selesai)) {
                return (int) $tarif->harga_per_jam;
            }
        }

        return null;
    }

    private function tidakDitemukan(string $jam): TarifTidakDitemukanException
    {
        return new TarifTidakDitemukanException("Tarif jam {$jam} tidak ditemukan untuk lapangan #{$this->field->id} pada {$this->tanggal}");
    }

    private static function keMenit(string $jam): int
    {
        [$jamJam, $menit] = array_pad(explode(':', $jam, 3), 2, '0');

        return (int) $jamJam * 60 + (int) $menit;
    }
}
