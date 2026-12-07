<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Field;
use App\Models\InAppNotification;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('admin_menyetujui_pembayaran_menjadi_dikonfirmasi_dengan_notifikasi', function () {   // TC-07
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    $p = $b->payments()->latest('id')->first();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.pembayaran.setujui', $p))->assertRedirect();

    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and($p->fresh()->status)->toBe(PaymentStatus::Lunas)
        ->and($p->fresh()->verified_by)->toBe($admin->id)
        ->and(InAppNotification::where('user_id', $b->user_id)->where('judul', 'like', '%Dikonfirmasi%')->exists())->toBeTrue();
});

it('admin_menolak_pembayaran_dengan_alasan', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguVerifikasi]);
    $p = $b->payments()->latest('id')->first();
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.pembayaran.tolak', $p), ['alasan' => 'Bukti tidak terbaca'])
        ->assertSessionHasNoErrors();
    expect($b->fresh()->status)->toBe(BookingStatus::Ditolak)
        ->and($b->fresh()->alasan)->toBe('Bukti tidak terbaca')
        ->and($p->fresh()->status)->toBe(PaymentStatus::Ditolak);
});

it('pelanggan_ditolak_dari_halaman_verifikasi', function () {                             // TC-06 lanjutan
    $p = Payment::factory()->create();
    $this->actingAs(User::factory()->create())->get('/admin/pembayaran')->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('admin.pembayaran.setujui', $p))->assertForbidden();
});

it('file_bukti_hanya_admin_atau_pemilik', function () {
    Storage::disk('local')->put('bukti/uji.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    $b = Booking::factory()->create();
    $p = $b->payments()->latest('id')->first();
    $p->update(['bukti_path' => 'bukti/uji.png']);
    $this->actingAs($b->user)->get(route('file.bukti', $p))->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get(route('file.bukti', $p))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('file.bukti', $p))->assertForbidden();
});

it('notifikasi_asing_403_dan_form_booking_terbuka_200', function () {                      // cakupan kecil Task 9
    $notifikasiLain = InAppNotification::factory()->create();
    $this->actingAs(User::factory()->create())->post('/notifikasi/'.$notifikasiLain->id.'/baca')->assertForbidden();
    $f = Field::factory()->withOperatingHours()->create();
    $this->actingAs(User::factory()->create())->get('/booking/'.$f->id)->assertOk();
});

it('admin_mengonfirmasi_pembayaran_via_whatsapp_tanpa_bukti', function () {
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->addMinutes(30)]);
    $p = $b->payments()->latest('id')->first();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.pembayaran.index'))->assertSee($b->kode_booking);
    $this->actingAs($admin)->post(route('admin.pembayaran.setujui', $p))->assertRedirect();

    expect($b->fresh()->status)->toBe(BookingStatus::Dikonfirmasi)
        ->and($b->fresh()->expired_at)->toBeNull()
        ->and($p->fresh()->status)->toBe(PaymentStatus::Lunas);
});

it('halaman_pembayaran_mengarah_ke_whatsapp_admin', function () {
    config(['kontak.whatsapp' => '081234567890']);
    $b = Booking::factory()->create(['status' => BookingStatus::MenungguPembayaran, 'expired_at' => now()->addMinutes(30)]);

    $this->actingAs($b->user)->get(route('pembayaran.show', $b))
        ->assertOk()
        ->assertSee('https://wa.me/6281234567890?text=', false)
        ->assertSee($b->kode_booking);
});
