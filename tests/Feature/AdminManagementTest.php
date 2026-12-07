<?php

use App\Enums\AktifStatus;
use App\Models\BlockedSlot;
use App\Models\Field;
use App\Models\User;

it('admin_dapat_menambah_dan_mengubah_lapangan', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.lapangan.store'), [
            'nama' => 'Lapangan Uji',
            'jenis_lantai' => 'Rumput Sintetis',
            'deskripsi' => 'Lapangan untuk pengujian.',
            'status' => AktifStatus::Aktif->value,
            'harga_per_jam' => 125000,
        ])
        ->assertRedirect(route('admin.lapangan.index'));

    $field = Field::query()->where('nama', 'Lapangan Uji')->firstOrFail();

    expect($field->pricing()->count())->toBe(2)
        ->and($field->pricing()->min('harga_per_jam'))->toBe(125000);

    $this->actingAs($admin)
        ->put(route('admin.lapangan.update', $field), [
            'nama' => 'Lapangan Uji Diubah',
            'jenis_lantai' => 'Vinyl',
            'deskripsi' => 'Deskripsi baru.',
            'status' => AktifStatus::Nonaktif->value,
            'harga_per_jam' => 150000,
        ])
        ->assertRedirect(route('admin.lapangan.index'));

    expect($field->fresh())
        ->nama->toBe('Lapangan Uji Diubah')
        ->status->toBe(AktifStatus::Nonaktif);

    expect($field->pricing()->min('harga_per_jam'))->toBe(150000);
});

it('pelanggan_tidak_boleh_mengelola_lapangan', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.lapangan.index'))
        ->assertForbidden();
});

it('admin_dapat_menyimpan_jam_operasional', function () {
    $admin = User::factory()->admin()->create();
    $field = Field::factory()->create();

    $jam = [];
    foreach (range(1, 7) as $hari) {
        $jam[$hari] = ['buka' => '08:00', 'tutup' => '22:00'];
    }

    $this->actingAs($admin)
        ->put(route('admin.jadwal.jam', $field), ['jam' => $jam])
        ->assertRedirect(route('admin.jadwal.index', ['field' => $field->id]));

    expect($field->operatingHours()->where('hari', 1)->first()?->jam_buka)->toBe('08:00:00');
});

it('admin_dapat_memblokir_dan_menghapus_slot', function () {
    $admin = User::factory()->admin()->create();
    $field = Field::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.jadwal.blokir.store', $field), [
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'alasan' => 'Perawatan lapangan',
        ])
        ->assertRedirect(route('admin.jadwal.index', ['field' => $field->id]));

    $slot = BlockedSlot::query()->where('field_id', $field->id)->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('admin.jadwal.blokir.destroy', $slot))
        ->assertRedirect(route('admin.jadwal.index', ['field' => $field->id]));

    expect(BlockedSlot::query()->whereKey($slot->id)->exists())->toBeFalse();
});
