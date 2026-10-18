<?php

use App\Enums\AktifStatus;
use App\Models\Field;

it('beranda_dan_halaman_publik_bisa_dibuka_tamu', function () {
    $f = Field::factory()->withOperatingHours()->create(['nama' => 'Lapangan Utama']);
    $this->get('/')->assertOk()->assertSee('Lapangan Utama');
    $this->get('/lapangan')->assertOk()->assertSee('Lapangan Utama');
    $this->get('/lapangan/'.$f->id)->assertOk()->assertSee($f->nama);
    $this->get(route('jadwal.show', ['field' => $f->id, 'tanggal' => now()->addDay()->toDateString()]))
        ->assertOk()->assertSee('Tersedia');
});

it('menyembunyikan_lapangan_nonaktif', function () {
    $f = Field::factory()->create(['status' => AktifStatus::Nonaktif]);
    $this->get('/lapangan/'.$f->id)->assertNotFound();
});
