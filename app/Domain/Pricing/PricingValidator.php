<?php

namespace App\Domain\Pricing;

use App\Enums\DayType;
use App\Models\Field;
use App\Models\OperatingHour;

class PricingValidator
{
    /**
     * @param  list<array{jam_mulai: string, jam_selesai: string, harga_per_jam: int}>  $rentang
     * @return list<string>
     */
    public static function cek(Field $field, DayType $tipe, array $rentang): array
    {
        usort($rentang, fn (array $a, array $b): int => self::keMenit($a['jam_mulai']) <=> self::keMenit($b['jam_mulai']));

        $pesan = [];

        $prevEnd = null;
        foreach ($rentang as $item) {
            $mulai = self::keMenit($item['jam_mulai']);
            $selesai = self::keMenit($item['jam_selesai']);

            if ($prevEnd !== null && $mulai < $prevEnd) {
                $pesan[] = sprintf(
                    'tumpang tindih pada rentang %s–%s',
                    self::keJam($mulai),
                    self::keJam(min($prevEnd, $selesai)),
                );
            }

            $prevEnd = $prevEnd === null ? $selesai : max($prevEnd, $selesai);
        }

        $jendela = self::jendelaOperasional($field, $tipe);
        if ($jendela === null) {
            return $pesan;
        }

        [$buka, $tutup] = $jendela;

        if ($rentang === []) {
            $pesan[] = sprintf('celah %s–%s belum tercakup tarif', self::keJam($buka), self::keJam($tutup));

            return $pesan;
        }

        $pertama = $rentang[0];
        $mulaiPertama = self::keMenit($pertama['jam_mulai']);
        if ($mulaiPertama > $buka) {
            $pesan[] = sprintf('celah %s–%s belum tercakup tarif', self::keJam($buka), $pertama['jam_mulai']);
        } elseif ($mulaiPertama < $buka) {
            $pesan[] = sprintf('rentang mulai %s melewati jam buka %s', $pertama['jam_mulai'], self::keJam($buka));
        }

        $tutupSebelumnya = self::keMenit($pertama['jam_selesai']);
        foreach (array_slice($rentang, 1) as $item) {
            $mulai = self::keMenit($item['jam_mulai']);
            $selesai = self::keMenit($item['jam_selesai']);

            if ($mulai > $tutupSebelumnya) {
                $pesan[] = sprintf('celah %s–%s belum tercakup tarif', self::keJam($tutupSebelumnya), $item['jam_mulai']);
            }

            $tutupSebelumnya = max($tutupSebelumnya, $selesai);
        }

        if ($tutupSebelumnya < $tutup) {
            $pesan[] = sprintf('celah %s–%s belum tercakup tarif', self::keJam($tutupSebelumnya), self::keJam($tutup));
        } elseif ($tutupSebelumnya > $tutup) {
            $pesan[] = sprintf('rentang selesai %s melewati jam tutup %s', self::keJam($tutupSebelumnya), self::keJam($tutup));
        }

        return $pesan;
    }

    /**
     * @return array{int, int}|null
     */
    private static function jendelaOperasional(Field $field, DayType $tipe): ?array
    {
        $hari = $tipe === DayType::Kerja ? [1, 2, 3, 4, 5] : [6, 7];

        $jam = $field->operatingHours()
            ->whereIn('hari', $hari)
            ->get()
            ->filter(fn (OperatingHour $operatingHour): bool => $operatingHour->jam_buka !== null && $operatingHour->jam_tutup !== null);

        if ($jam->isEmpty()) {
            return null;
        }

        return [
            self::keMenit((string) $jam->min('jam_buka')),
            self::keMenit((string) $jam->max('jam_tutup')),
        ];
    }

    private static function keMenit(string $jam): int
    {
        [$jamJam, $menit] = array_pad(explode(':', $jam, 3), 2, '0');

        return (int) $jamJam * 60 + (int) $menit;
    }

    private static function keJam(int $menit): string
    {
        return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
    }
}
