<?php

namespace App\Domain\Booking;

use App\Domain\Pricing\PricingCalculator;
use App\Enums\BookingStatus;
use App\Enums\SlotStatus;
use App\Exceptions\TarifTidakDitemukanException;
use App\Models\BlockedSlot;
use App\Models\Booking;
use App\Models\Field;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SlotGrid
{
    /** @return list<Slot> */
    public static function forField(Field $field, string $tanggal): array
    {
        $hari = Carbon::parse($tanggal)->dayOfWeek;
        $operasional = $field->operatingHours()
            ->where('hari', $hari === 0 ? 7 : $hari)
            ->first();

        if ($operasional === null || $operasional->jam_buka === null || $operasional->jam_tutup === null) {
            return [];
        }

        $kalkulator = new PricingCalculator($field, $tanggal);
        $blokir = $field->blockedSlots()->where('tanggal', $tanggal)->get();
        $bookingHari = $field->bookings()->where('tanggal', $tanggal)->get();
        $terpesan = $bookingHari->filter(fn (Booking $b): bool => in_array($b->status, [BookingStatus::Dikonfirmasi, BookingStatus::Selesai], true));
        $ditahan = $bookingHari->filter(fn (Booking $b): bool => self::ditahan($b));

        $slots = [];
        $tutup = self::menit((string) $operasional->jam_tutup);
        for ($mulai = self::menit((string) $operasional->jam_buka); $mulai + 60 <= $tutup; $mulai += 60) {
            $jamMulai = self::format($mulai);
            $status = self::statusSlot($mulai, $blokir, $terpesan, $ditahan);
            $slots[] = new Slot(
                $jamMulai,
                self::format($mulai + 60),
                self::harga($kalkulator, $jamMulai),
                $status,
                $status === SlotStatus::Tersedia && ! self::lampau($tanggal, $jamMulai),
            );
        }

        return $slots;
    }

    private static function ditahan(Booking $booking): bool
    {
        if ($booking->status === BookingStatus::MenungguVerifikasi) {
            return true;
        }

        if ($booking->status !== BookingStatus::MenungguPembayaran) {
            return false;
        }

        return $booking->expired_at === null || Carbon::parse((string) $booking->expired_at)->isFuture();
    }

    /**
     * @param  Collection<int, BlockedSlot>  $blokir
     * @param  Collection<int, Booking>  $terpesan
     * @param  Collection<int, Booking>  $ditahan
     */
    private static function statusSlot(int $mulai, Collection $blokir, Collection $terpesan, Collection $ditahan): SlotStatus
    {
        if (self::tumpangTindih($blokir, $mulai)) {
            return SlotStatus::Diblokir;
        }
        if (self::tumpangTindih($terpesan, $mulai)) {
            return SlotStatus::Terpesan;
        }
        if (self::tumpangTindih($ditahan, $mulai)) {
            return SlotStatus::Ditahan;
        }

        return SlotStatus::Tersedia;
    }

    /**
     * @template T of BlockedSlot|Booking
     *
     * @param  Collection<int, T>  $rentang
     */
    private static function tumpangTindih(Collection $rentang, int $mulai): bool
    {
        return $rentang->contains(function (BlockedSlot|Booking $item) use ($mulai): bool {
            $awal = self::menit((string) $item->jam_mulai);
            $akhir = self::menit((string) $item->jam_selesai);

            return $awal < $mulai + 60 && $akhir > $mulai;
        });
    }

    private static function harga(PricingCalculator $kalkulator, string $jamMulai): int
    {
        try {
            return $kalkulator->hargaPerJam($jamMulai);
        } catch (TarifTidakDitemukanException) {
            return 0;
        }
    }

    private static function lampau(string $tanggal, string $jamMulai): bool
    {
        return Carbon::parse("{$tanggal} {$jamMulai}") <= now();
    }

    private static function menit(string $jam): int
    {
        [$jamJam, $menit] = array_pad(explode(':', $jam, 3), 2, '0');

        return (int) $jamJam * 60 + (int) $menit;
    }

    private static function format(int $menit): string
    {
        return sprintf('%02d:%02d', intdiv($menit, 60), $menit % 60);
    }
}
