<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use Illuminate\Http\UploadedFile;

it('menolak_bukti_5mb_dan_bukan_gambar', function () {                                  // TC-05
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->create('besar.jpg', 5120)])
        ->assertSessionHasErrors('bukti');
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->create('app.exe', 10, 'application/x-msdownload')])
        ->assertSessionHasErrors('bukti');
});

it('upload_bukti_sah_mengubah_status_ke_menunggu_verifikasi', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->image('bukti.png')])
        ->assertRedirect(route('riwayat.show', $b))->assertSessionHasNoErrors();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi)
        ->and($b->payments()->latest('id')->first()->status)->toBe(PaymentStatus::MenungguVerifikasi);
});

it('pembayaran_booking_selain_menunggu_pembayaran_ditolak', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::Dikonfirmasi]);
    $this->actingAs($b->user)->get('/pembayaran/'.$b->id)->assertForbidden();
});

it('booking_kedaluwarsa_tidak_bisa_dibayar', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::Kedaluwarsa, 'expired_at' => now()->subMinutes(5)]);
    $this->actingAs($b->user)->get('/pembayaran/'.$b->id)->assertForbidden();
    $this->actingAs($b->user)->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->image('bukti.png')])
        ->assertForbidden();
});

it('tamu_dialihkan_ke_login_saat_upload_pembayaran', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $this->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->image('bukti.png')])
        ->assertRedirect('/login');
});
