<?php

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\InAppNotification;
use App\Models\Promo;
use App\Models\Review;
use Illuminate\Database\QueryException;

it('enforces_unique_promo_code_with_zero_initial_counter', function () {
    $promo = Promo::factory()->create();
    expect($promo->terpakai)->toBe(0)
        ->and(fn () => Promo::factory()->create(['kode' => $promo->kode]))->toThrow(QueryException::class);
});

it('allows_only_one_review_per_booking', function () {
    $booking = Booking::factory()->create();
    Review::factory()->for($booking)->create();
    expect(fn () => Review::factory()->for($booking)->create())->toThrow(QueryException::class);
});

it('creates_notification_with_dibaca_false', function () {
    $n = InAppNotification::factory()->create();
    expect($n->dibaca)->toBeFalse();
});

it('appends_activity_log_without_updated_at', function () {
    ActivityLog::record(null, 'tes.aksi', ['kunci' => 'nilai']);
    expect(ActivityLog::latest()->first()->aksi)->toBe('tes.aksi')
        ->and(ActivityLog::UPDATED_AT)->toBeNull();
});
