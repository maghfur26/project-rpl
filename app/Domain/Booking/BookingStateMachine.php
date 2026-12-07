<?php

namespace App\Domain\Booking;

use App\Enums\BookingStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ActivityLog;
use App\Models\Booking;

class BookingStateMachine
{
    /**
     * @var array<string, array<string, list<string>>>
     */
    private const array MATRIKS = [
        'menunggu_pembayaran' => [
            'menunggu_verifikasi' => ['pelanggan', 'sistem'],
            // admin: pembayaran dikonfirmasi lewat WhatsApp tanpa unggah bukti.
            'dikonfirmasi' => ['sistem', 'admin'],
            'kedaluwarsa' => ['sistem'],
            'dibatalkan' => ['pelanggan', 'admin'],
        ],
        'menunggu_verifikasi' => [
            'dikonfirmasi' => ['admin'],
            'ditolak' => ['admin'],
        ],
        'dikonfirmasi' => [
            'selesai' => ['admin'],
            'dibatalkan' => ['admin'],
        ],
        'ditolak' => [],
        'dibatalkan' => [],
        'kedaluwarsa' => [],
        'selesai' => [],
    ];

    public static function transisi(Booking $booking, BookingStatus $ke, string $aktor, ?int $userId = null, ?string $alasan = null): Booking
    {
        $dari = $booking->status;
        $aktorDiizinkan = self::MATRIKS[$dari->value][$ke->value] ?? null;

        if ($aktorDiizinkan === null || ! in_array($aktor, $aktorDiizinkan, true)) {
            throw new InvalidTransitionException('Transisi status booking tidak diizinkan.');
        }

        $booking->status = $ke;

        if ($alasan !== null) {
            $booking->alasan = $alasan;
        }

        if ($dari === BookingStatus::MenungguPembayaran) {
            $booking->expired_at = null;
        }

        $booking->save();

        ActivityLog::record($userId, 'booking.status', [
            'dari' => $dari->value,
            'ke' => $ke->value,
            'aktor' => $aktor,
            'alasan' => $alasan,
        ]);

        return $booking;
    }
}
