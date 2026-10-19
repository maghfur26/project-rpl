<?php

use App\Domain\Payment\PaymentGatewayInterface;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\User;

function payload_webhook(array $payment, string $status, array $extra = []): array
{
    $payload = array_merge([
        'order_id' => $payment['order_id'], 'status_code' => '200',
        'gross_amount' => (string) $payment['jumlah'], 'transaction_status' => $status,
    ], $extra);
    $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('midtrans.server_key'));

    return $payload;
}

function booking_dengan_order_midtrans(): Booking
{
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran]);
    $b->payments()->update(['metode' => PaymentMethod::Midtrans, 'order_id' => 'FB-261018-MIDT-1']);

    return $b;
}

it('webhook_signature_salah_ditolak_403', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $payload = payload_webhook($p->toArray(), 'settlement');
    $payload['signature_key'] = 'palsu';
    $this->postJson('/midtrans/callback', $payload)->assertForbidden();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguPembayaran);
});

it('settlement_mengonfirmasi_booking', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $this->postJson('/midtrans/callback', payload_webhook($p->toArray(), 'settlement'))->assertOk();
    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::Lunas);
});

it('webhook_settlement_ganda_idempoten', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $payload = payload_webhook($p->toArray(), 'settlement');
    $this->postJson('/midtrans/callback', $payload)->assertOk();
    $this->postJson('/midtrans/callback', $payload)->assertOk();
    expect(ActivityLog::where('aksi', 'booking.status')->count())->toBe(1)
        ->and($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi);
});

it('challenge_menahan_ke_menunggu_verifikasi', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $this->postJson('/midtrans/callback', payload_webhook($p->toArray(), 'challenge'))->assertOk();
    expect($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::MenungguVerifikasi);
});

it('fake_gateway_menghasilkan_url_halaman_uji', function () {
    $b = booking_dengan_order_midtrans();
    $r = app(PaymentGatewayInterface::class)->buatPembayaran($b->payments()->first());
    expect($r->redirectUrl)->toContain('/midtrans/uji/');
    $this->get($r->redirectUrl)->assertOk();
});

it('webhook_order_id_tidak_dikenal_ditolak', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();
    $payload = payload_webhook($p->toArray(), 'settlement', ['order_id' => 'FB-TIDAK-ADA']);
    $this->postJson('/midtrans/callback', $payload)->assertNotFound();
});

it('webhook_payload_bentuk_array_ditolak_tanpa_500', function () {
    booking_dengan_order_midtrans();
    $this->postJson('/midtrans/callback', [
        'order_id' => ['FB-261018-MIDT-1'],
        'status_code' => '200',
        'gross_amount' => '100000',
        'transaction_status' => 'settlement',
        'signature_key' => hash('sha512', 'Array200100000'.config('midtrans.server_key')),
    ])->assertForbidden();
});

it('challenge_lalu_settlement_tetap_di_antrean_admin_dan_bisa_disetujui', function () {
    $b = booking_dengan_order_midtrans();
    $p = $b->payments()->first();

    $this->postJson('/midtrans/callback', payload_webhook($p->toArray(), 'challenge'))->assertOk();
    $this->postJson('/midtrans/callback', payload_webhook($p->toArray(), 'settlement'))->assertOk();

    expect($p->fresh()->status)->toBe(PaymentStatus::Lunas)
        ->and($b->fresh()->status)->toBe(BookingStatus::MenungguVerifikasi);

    $admin = User::factory()->admin()->create();
    $antrean = $this->actingAs($admin)->get(route('admin.pembayaran.index'))
        ->assertOk()
        ->viewData('payments');
    expect($antrean->pluck('id')->all())->toContain($p->id);

    $this->actingAs($admin)->post(route('admin.pembayaran.setujui', $p))->assertRedirect();
    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::Lunas);
});
