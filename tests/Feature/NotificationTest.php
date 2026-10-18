<?php

use App\Enums\BookingStatus;
use App\Jobs\SendBookingNotification;
use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\InAppNotification;
use App\Services\BookingNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

it('mendorong_job_notifikasi_ke_queue_database', function () {
    Queue::fake();
    $b = Booking::factory()->create();
    BookingNotifier::kirim($b, 'dibuat');
    Queue::assertPushed(SendBookingNotification::class, fn ($job) => $job->bookingId === $b->id && $job->peristiwa === 'dibuat');
});

it('job_menulis_notifikasi_in_app_dan_mengirim_email', function () {
    Mail::fake();
    $b = Booking::factory()->create(['status' => BookingStatus::Dikonfirmasi]);
    (new SendBookingNotification($b->id, 'dikonfirmasi'))->handle();
    expect(InAppNotification::where('user_id', $b->user_id)->latest('id')->first()->pesan)
        ->toContain($b->kode_booking);
    Mail::assertSent(BookingMail::class, fn (BookingMail $mail) => $mail->hasTo($b->user->email));
});

it('pesan_kedaluwarsa_tidak_mengandung_expired_at_yang_dinolkan', function () {
    Mail::fake();
    $b = Booking::factory()->create(['status' => BookingStatus::Kedaluwarsa, 'expired_at' => null]);
    (new SendBookingNotification($b->id, 'kedaluwarsa'))->handle();
    $n = InAppNotification::where('user_id', $b->user_id)->latest('id')->first();
    expect($n->judul)->toBe("Booking {$b->kode_booking} Kedaluwarsa")
        ->and($n->pesan)->toBe("Booking {$b->kode_booking} kedaluwarsa karena pembayaran tidak diselesaikan.");
    Mail::assertSent(BookingMail::class, fn (BookingMail $mail) => $mail->hasTo($b->user->email));
});
