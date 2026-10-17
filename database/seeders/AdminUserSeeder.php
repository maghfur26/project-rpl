<?php

namespace Database\Seeders;

use App\Enums\AktifStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default admin account.
     */
    public function run(): void
    {
        User::forceCreate([
            'nama' => 'Admin FutsalBook',
            'email' => 'admin@futsalbook.test',
            'no_hp' => '081234567890',
            'password' => Hash::make('password'),
            'role' => Role::Admin,
            'status' => AktifStatus::Aktif,
        ]);
    }
}
