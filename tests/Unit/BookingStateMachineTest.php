<?php

use App\Domain\Booking\BookingStateMachine;
use App\Enums\BookingStatus;
use App\Exceptions\InvalidTransitionException;
use App\Models\ActivityLog;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('mengizinkan_transisi_sesuai_matriks_dan_mencatat_log', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    BookingStateMachine::transisi($b, BookingStatus::Dikonfirmasi, 'admin', userId: $b->user_id);
    expect($b->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and(ActivityLog::latest()->first()->aksi)->toBe('booking.status');
});

it('menolak_transisi_di_luar_matriks', function () {          // SRS-F-26
    $b = Booking::factory()->create(['status' => BookingStatus::Selesai]);
    expect(fn () => BookingStateMachine::transisi($b, BookingStatus::Dikonfirmasi, 'admin'))
        ->toThrow(InvalidTransitionException::class);
});

it('menolak_aktor_yang_tidak_dibenarkan', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    expect(fn () => BookingStateMachine::transisi($b, BookingStatus::Dikonfirmasi, 'pelanggan'))
        ->toThrow(InvalidTransitionException::class);
    expect(fn () => BookingStateMachine::transisi($b, BookingStatus::Ditolak, 'sistem'))
        ->toThrow(InvalidTransitionException::class);
});

it('mengosongkan_expired_at_keluar_dari_menunggu_pembayaran', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->addMinutes(30)]);
    BookingStateMachine::transisi($b, BookingStatus::MenungguVerifikasi, 'pelanggan');
    expect($b->expired_at)->toBeNull();
});
