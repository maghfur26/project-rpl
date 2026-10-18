<?php

namespace App\Domain\Booking;

use App\Domain\Pricing\PricingCalculator;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\SlotTidakTersediaException;
use App\Exceptions\TarifTidakDitemukanException;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Field;
use App\Models\User;
use App\Services\BookingNotifier;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    private const int BATAS_HARI = 30;

    private const int MASA_TENGGANG_MENIT = 30;

    public function buat(User $pelanggan, Field $field, string $tanggal, string $jamMulai, string $jamSelesai): Booking
    {
        $booking = $this->transaksiUnik($pelanggan, $field, $tanggal, $jamMulai, $jamSelesai);

        ActivityLog::record($pelanggan->id, 'booking.dibuat', [
            'kode_booking' => $booking->kode_booking,
            'field_id' => $field->id,
            'tanggal' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'total_harga' => $booking->total_harga,
        ]);

        BookingNotifier::kirim($booking, 'dibuat');

        return $booking;
    }

    private function transaksiUnik(User $pelanggan, Field $field, string $tanggal, string $jamMulai, string $jamSelesai): Booking
    {
        $percobaan = 0;

        while (true) {
            try {
                return DB::transaction(fn (): Booking => $this->simpan($pelanggan, $field, $tanggal, $jamMulai, $jamSelesai));
            } catch (QueryException $e) {
                if (++$percobaan >= 3 || ! $this->kodeDuplikat($e)) {
                    throw $e;
                }
            }
        }
    }

    private function simpan(User $pelanggan, Field $field, string $tanggal, string $jamMulai, string $jamSelesai): Booking
    {
        DB::table('fields')->where('id', $field->id)->lockForUpdate()->first();

        $this->cekTumpangTindih($field, $tanggal, $jamMulai, $jamSelesai);
        $this->validasiWaktu($tanggal, $jamMulai, $jamSelesai);

        try {
            $subtotal = (new PricingCalculator($field, $tanggal))->total($jamMulai, $jamSelesai);
        } catch (TarifTidakDitemukanException) {
            throw ValidationException::withMessages([
                'tanggal' => 'Tarif untuk jadwal ini belum tersedia.',
            ]);
        }

        $booking = new Booking;
        $booking->kode_booking = $this->kodeUnik($tanggal);
        $booking->user_id = $pelanggan->id;
        $booking->field_id = $field->id;
        $booking->tanggal = $tanggal;
        $booking->jam_mulai = $jamMulai;
        $booking->jam_selesai = $jamSelesai;
        $booking->subtotal = $subtotal;
        $booking->diskon = 0;
        $booking->total_harga = $subtotal;
        $booking->status = BookingStatus::MenungguPembayaran;
        $booking->expired_at = now()->addMinutes(self::MASA_TENGGANG_MENIT);
        $booking->sumber = BookingSource::Online;
        $booking->created_by = $pelanggan->id;
        $booking->save();

        $booking->payments()->create([
            'metode' => PaymentMethod::ManualTransfer,
            'jumlah' => $booking->total_harga,
            'status' => PaymentStatus::BelumDibayar,
        ]);

        return $booking;
    }

    private function cekTumpangTindih(Field $field, string $tanggal, string $jamMulai, string $jamSelesai): void
    {
        $bertabrakan = $field->bookings()
            ->where('tanggal', $tanggal)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->whereIn('status', [
                BookingStatus::MenungguPembayaran->value,
                BookingStatus::MenungguVerifikasi->value,
                BookingStatus::Dikonfirmasi->value,
            ])
            ->get()
            ->contains(function (Booking $booking): bool {
                if ($booking->status !== BookingStatus::MenungguPembayaran) {
                    return true;
                }

                return $booking->expired_at === null
                    || Carbon::parse((string) $booking->expired_at)->isFuture();
            });

        if ($bertabrakan) {
            throw new SlotTidakTersediaException('Slot sudah tidak tersedia. Silakan pilih jadwal lain.');
        }
    }

    private function validasiWaktu(string $tanggal, string $jamMulai, string $jamSelesai): void
    {
        $mulai = Carbon::parse("{$tanggal} {$jamMulai}");
        $selesai = Carbon::parse("{$tanggal} {$jamSelesai}");
        $durasi = (int) $mulai->diffInMinutes($selesai);

        if ($durasi < 60) {
            throw ValidationException::withMessages(['jam_selesai' => 'Durasi booking minimal 1 jam.']);
        }

        if ($durasi % 60 !== 0) {
            throw ValidationException::withMessages(['jam_selesai' => 'Durasi booking harus kelipatan 1 jam.']);
        }

        if ($mulai->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['jam_mulai' => 'Waktu booking sudah lewat. Silakan pilih jadwal lain.']);
        }

        if (Carbon::parse($tanggal)->startOfDay()->gt(now()->addDays(self::BATAS_HARI)->startOfDay())) {
            throw ValidationException::withMessages(['tanggal' => 'Booking maksimal '.self::BATAS_HARI.' hari ke depan.']);
        }
    }

    private function kodeUnik(string $tanggal): string
    {
        do {
            $kode = 'FB-'.Carbon::parse($tanggal)->format('ymd').'-'.Str::upper(Str::random(4));
        } while (Booking::where('kode_booking', $kode)->exists());

        return $kode;
    }

    private function kodeDuplikat(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'Duplicate entry');
    }
}
