<?php

use App\Domain\Booking\BookingService;
use App\Enums\BookingStatus;
use App\Enums\DayType;
use App\Mail\BookingMail;
use App\Models\Field;
use App\Models\Pricing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

it('alur_penuh_booking_sampai_dikonfirmasi', function () {                                // UAT (spec §13)
    Mail::fake();
    $field = Field::factory()->withOperatingHours()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 150000]);
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::AkhirPekan, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 200000]);
    $pelanggan = User::factory()->create();
    $admin = User::factory()->admin()->create();

    // 1. pelanggan booking lewat service (rute HTTP diuji di Task 9)
    $b = app(BookingService::class)->buat($pelanggan, $field, now()->addDay()->toDateString(), '10:00', '12:00');
    expect($b->status)->toBe(BookingStatus::MenungguPembayaran);

    // 2. unggah bukti
    $this->actingAs($pelanggan)->post('/pembayaran/'.$b->id, ['bukti' => UploadedFile::fake()->image('bukti.png')])
        ->assertSessionHasNoErrors();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi);

    // 3. admin menyetujui
    $this->actingAs($admin)->post(route('admin.pembayaran.setujui', $b->payments()->latest('id')->first()))
        ->assertRedirect();

    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi);
    Mail::assertSent(BookingMail::class, fn (BookingMail $m) => $m->hasTo($pelanggan->email)
        && str_contains($m->judul, 'Dikonfirmasi'));
});
