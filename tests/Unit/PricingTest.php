<?php

use App\Domain\Pricing\PricingCalculator;
use App\Domain\Pricing\PricingValidator;
use App\Enums\DayType;
use App\Exceptions\TarifTidakDitemukanException;
use App\Models\Field;
use App\Models\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('memilih_tipe_hari_dari_tanggal', function () {
    expect(DayType::forDate(new DateTime('2026-10-19')))->toBe(DayType::Kerja)      // Senin
        ->and(DayType::forDate(new DateTime('2026-10-24')))->toBe(DayType::AkhirPekan) // Sabtu
        ->and(DayType::forDate(new DateTime('2026-10-25')))->toBe(DayType::AkhirPekan); // Minggu
});

it('menghitung_harga_per_jam_dan_total', function () {
    $field = Field::factory()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '18:00', 'harga_per_jam' => 100000]);
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '18:00', 'jam_selesai' => '23:00', 'harga_per_jam' => 150000]);
    $k = new PricingCalculator($field, '2026-10-19'); // Senin
    expect($k->hargaPerJam('18:00'))->toBe(150000)
        ->and($k->total('16:00', '20:00'))->toBe(100000 * 2 + 150000 * 2);
});

it('melempar_bila_tarif_tidak_menutupi_jam', function () {
    $field = Field::factory()->create();
    Pricing::factory()->for($field)->create(['tipe_hari' => DayType::Kerja, 'jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'harga_per_jam' => 100000]);
    expect(fn () => (new PricingCalculator($field, '2026-10-19'))->total('11:00', '13:00'))
        ->toThrow(TarifTidakDitemukanException::class);
});

it('menolak_pricing_dengan_celah_dan_tumpang_tindih', function () {
    $field = Field::factory()->withOperatingHours()->create(); // 08:00–22:00 tiap hari
    expect(implode(' | ', PricingValidator::cek($field, DayType::Kerja, [
        ['jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'harga_per_jam' => 100000],
        ['jam_mulai' => '13:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 100000],
    ])))->toContain('celah');   // celah 12:00–13:00

    expect(implode(' | ', PricingValidator::cek($field, DayType::Kerja, [
        ['jam_mulai' => '08:00', 'jam_selesai' => '14:00', 'harga_per_jam' => 100000],
        ['jam_mulai' => '13:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 100000],
    ])))->toContain('tumpang tindih');

    expect(PricingValidator::cek($field, DayType::Kerja, [
        ['jam_mulai' => '08:00', 'jam_selesai' => '22:00', 'harga_per_jam' => 100000],
    ]))->toBe([]);
});
