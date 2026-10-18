<?php

namespace App\Jobs;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\InAppNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class SendBookingNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $bookingId,
        public readonly string $peristiwa,
    ) {}

    public function handle(): void
    {
        $booking = Booking::find($this->bookingId);
        $user = $booking?->user;

        if ($booking === null || $user === null) {
            return;
        }

        [$judul, $pesan] = $this->susun($booking);

        InAppNotification::create([
            'user_id' => $booking->user_id,
            'judul' => $judul,
            'pesan' => $pesan,
        ]);

        Mail::to($user->email)->send(new BookingMail($booking, $this->peristiwa, $judul, $pesan));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function susun(Booking $booking): array
    {
        $kode = (string) $booking->kode_booking;
        $total = 'Rp '.number_format((int) $booking->total_harga, 0, ',', '.');
        $batasBayar = (string) $booking->expired_at;

        return match ($this->peristiwa) {
            'dibuat' => [
                "Booking {$kode} dibuat",
                "Booking {$kode} berhasil dibuat dengan total {$total}. Batas pembayaran: {$batasBayar}.",
            ],
            'dikonfirmasi' => [
                "Booking {$kode} Dikonfirmasi",
                "Booking {$kode} telah dikonfirmasi dengan total {$total}.",
            ],
            'ditolak' => [
                "Booking {$kode} Ditolak",
                "Booking {$kode} ditolak. Alasan: {$booking->alasan}.",
            ],
            'kedaluwarsa' => [
                "Booking {$kode} Kedaluwarsa",
                "Booking {$kode} kedaluwarsa karena batas pembayaran {$batasBayar} terlampaui.",
            ],
            default => throw new InvalidArgumentException("Peristiwa tidak dikenal: {$this->peristiwa}"),
        };
    }
}
