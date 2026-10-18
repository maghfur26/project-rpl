<?php

use App\Enums\BookingStatus;
use App\Enums\DayType;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Pricing;
use App\Models\User;

it('tamu_dialihkan_ke_login_saat_konfirmasi_booking', function () {
    $f = Field::factory()->withOperatingHours()->create();
    $this->post('/booking', ['field_id' => $f->id, 'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '11:00'])
        ->assertRedirect('/login');
});

it('pelanggan_booking_lewat_http_mendapat_kode_dan_halaman_pembayaran', function () {   // TC-01 HTTP
    $f = Field::factory()->withOperatingHours()->create();
    Pricing::factory()->for($f)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 150000]);
    Pricing::factory()->for($f)->create(['tipe_hari' => DayType::AkhirPekan, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 200000]);
    $this->actingAs(User::factory()->create())
        ->post('/booking', ['field_id' => $f->id, 'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => '10:00', 'jam_selesai' => '12:00'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();
    $b = Booking::latest('id')->first();
    expect($b->status)->toBe(BookingStatus::MenungguPembayaran)
        ->and(session('sukses'))->toContain($b->kode_booking);
});

it('slot_sudah_dipesan_menghasilkan_error_sesi', function () {      // TC-02 HTTP
    $f = Field::factory()->withOperatingHours()->create();
    $t = now()->addDay()->toDateString();
    Booking::factory()->for($f)->create(['tanggal' => $t, 'jam_mulai' => '10:00', 'jam_selesai' => '12:00', 'status' => BookingStatus::Dikonfirmasi]);
    $this->actingAs(User::factory()->create())
        ->from(route('booking.create', ['field' => $f->id, 'tanggal' => $t]))
        ->post('/booking', ['field_id' => $f->id, 'tanggal' => $t, 'jam_mulai' => '11:00', 'jam_selesai' => '13:00'])
        ->assertSessionHasErrors('jam_mulai');
});

it('riwayat_hanya_menampilkan_booking_milik_sendiri', function () {
    $milik = Booking::factory()->create();
    $asing = Booking::factory()->create();
    $this->actingAs($milik->user)->get('/riwayat')
        ->assertOk()->assertSee($milik->kode_booking)->assertDontSee($asing->kode_booking);
    $this->actingAs($milik->user)->get('/riwayat/'.$asing->id)->assertForbidden();
});
