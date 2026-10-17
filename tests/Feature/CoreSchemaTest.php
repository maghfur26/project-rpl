<?php

use App\Enums\AktifStatus;
use App\Models\Field;
use App\Models\Pricing;
use App\Models\User;
use Illuminate\Database\QueryException;

it('creates_user_with_indonesian_columns_and_pelanggan_default', function () {
    $user = User::factory()->create();
    expect($user->nama)->not->toBeEmpty()
        ->and($user->no_hp)->toMatch('/^(08|628)[0-9]{7,12}$/')
        ->and($user->role->value)->toBe('pelanggan')
        ->and($user->status)->toBe(AktifStatus::Aktif);
});

it('enforces_unique_operating_hours_per_field_per_day', function () {
    $field = Field::factory()->withOperatingHours()->create();
    expect(fn () => $field->operatingHours()->create(['hari' => 1, 'jam_buka' => '08:00', 'jam_tutup' => '22:00']))
        ->toThrow(QueryException::class);
});

it('creates_seven_operating_hours_rows_via_factory', function () {
    expect(Field::factory()->withOperatingHours()->create()->operatingHours)->toHaveCount(7);
});

it('rejects_pricing_with_inverted_time_range', function () {
    $field = Field::factory()->create();
    expect(fn () => Pricing::factory()->for($field)->create(['jam_mulai' => '20:00', 'jam_selesai' => '18:00']))
        ->toThrow(QueryException::class);
});

it('deactivates_field_without_deleting', function () {
    $field = Field::factory()->create(['status' => AktifStatus::Aktif]);
    $field->update(['status' => AktifStatus::Nonaktif]);
    $this->assertDatabaseHas('fields', ['id' => $field->id, 'status' => 'nonaktif']);
});
