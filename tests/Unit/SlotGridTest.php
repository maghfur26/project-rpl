<?php

use App\Domain\Booking\SlotGrid;
use App\Enums\BookingStatus;
use App\Enums\DayType;
use App\Enums\SlotStatus;
use App\Models\BlockedSlot;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('membuat_slot_per_jam_dari_jam_operasional', function () {
    $field = Field::factory()->withOperatingHours()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 120000]);
    $slots = SlotGrid::forField($field, '2026-10-19');
    expect($slots)->toHaveCount(14)
        ->and($slots[0]->jamMulai)->toBe('08:00')
        ->and($slots[0]->status)->toBe(SlotStatus::Tersedia)
        ->and($slots[0]->harga)->toBe(120000);
});

it('menandai_status_diblokir_terpesan_ditahan', function () {
    $field = Field::factory()->withOperatingHours()->create();
    BlockedSlot::factory()->for($field)->create(['tanggal' => '2026-10-19', 'jam_mulai' => '09:00', 'jam_selesai' => '10:00']);
    Booking::factory()->for($field)->create(['tanggal' => '2026-10-19', 'jam_mulai' => '11:00', 'jam_selesai' => '12:00', 'status' => BookingStatus::Dikonfirmasi]);
    Booking::factory()->for($field)->create(['tanggal' => '2026-10-19', 'jam_mulai' => '13:00', 'jam_selesai' => '14:00', 'status' => BookingStatus::MenungguVerifikasi]);
    $byJam = collect(SlotGrid::forField($field, '2026-10-19'))->keyBy('jamMulai');
    expect($byJam['09:00']->status)->toBe(SlotStatus::Diblokir)
        ->and($byJam['11:00']->status)->toBe(SlotStatus::Terpesan)
        ->and($byJam['13:00']->status)->toBe(SlotStatus::Ditahan)
        ->and($byJam['15:00']->status)->toBe(SlotStatus::Tersedia);
});

it('mengabaikan_booking_yang_sudah_lewat_expired_at', function () {
    $field = Field::factory()->withOperatingHours()->create();
    Booking::factory()->for($field)->create([
        'tanggal' => '2026-10-19', 'jam_mulai' => '11:00', 'jam_selesai' => '12:00',
        'status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->subMinute(),
    ]);
    $byJam = collect(SlotGrid::forField($field, '2026-10-19'))->keyBy('jamMulai');
    expect($byJam['11:00']->status)->toBe(SlotStatus::Tersedia);
});

it('menutup_slot_lampau_pada_hari_ini', function () {
    $field = Field::factory()->withOperatingHours()->create();
    $sekarang = now();
    if ($sekarang->hour < 10) {
        $this->markTestSkipped('waktu server sebelum jam 10 — jam uji harus lewat');
    }
    $byJam = collect(SlotGrid::forField($field, $sekarang->toDateString()))->keyBy('jamMulai');
    expect($byJam['08:00']->bisaDipilih)->toBeFalse()
        ->and($byJam['08:00']->status)->toBe(SlotStatus::Tersedia);
});
