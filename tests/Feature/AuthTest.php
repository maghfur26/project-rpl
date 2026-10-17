<?php

use App\Enums\AktifStatus;
use App\Models\User;

it('requires_valid_indonesian_phone_on_registration', function () {
    foreach (['abc', '0812', '628123'] as $bad) {
        $this->from('/register')->post('/register', [
            'nama' => 'Uji', 'email' => 'uji'.md5($bad).'@test.local',
            'no_hp' => $bad, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('no_hp');
    }
    foreach (['081234567890', '6281234567890'] as $ok) {
        $this->post('/register', [
            'nama' => 'Uji', 'email' => uniqid().'@test.local',
            'no_hp' => $ok, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasNoErrors();
    }
});

it('registers_pelanggan_with_default_role', function () {
    $this->post('/register', ['nama' => 'Rizky', 'email' => 'rizky@test.local',
        'no_hp' => '081234567890', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
    $user = User::where('email', 'rizky@test.local')->firstOrFail();
    expect($user->role->value)->toBe('pelanggan')->and($user->status->value)->toBe('aktif');
});

it('blocks_pelanggan_from_admin_pages', function () {   // TC-06
    $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden();
});

it('allows_admin_into_admin_dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin/dashboard')->assertOk()->assertSee('Dashboard');
});

it('blocks_inactive_user_from_login', function () {
    User::factory()->create(['email' => 'nonaktif@test.local', 'password' => bcrypt('rahasia123'),
        'status' => AktifStatus::Nonaktif]);
    $this->from('/login')->post('/login', ['email' => 'nonaktif@test.local', 'password' => 'rahasia123'])
        ->assertSessionHasErrors(['email' => 'Akun Anda tidak aktif.']);
});
