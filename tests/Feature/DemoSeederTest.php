<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Field;
use App\Models\Payment;
use App\Models\Pricing;
use App\Models\User;
use Database\Seeders\DemoSeeder;

it('seeder_demo_membuat_data_lengkap_untuk_presentasi', function () {
    $this->seed(DemoSeeder::class);
    expect(Field::where('status', 'aktif')->count())->toBe(3)
        ->and(Field::count())->toBe(3);
    expect(Field::first()->operatingHours)->toHaveCount(7);
    expect(Pricing::count())->toBe(12);              // 3 lapangan × 2 tipe × 2 rentang
    expect(User::where('email', 'budi@futsalbook.test')->exists())->toBeTrue();
    foreach (BookingStatus::cases() as $status) {
        expect(Booking::where('status', $status)->exists())->toBeTrue();
    }
    expect(Payment::whereNotNull('bukti_path')->exists())->toBeTrue();
});
