<?php

namespace Tests\Feature;

use App\Enums\AktifStatus;
use App\Enums\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_db_seed_command_persists_admin_role_and_status(): void
    {
        $exitCode = Artisan::call('db:seed', ['--class' => AdminUserSeeder::class]);

        $this->assertSame(0, $exitCode);

        $admin = User::where('email', 'admin@futsalbook.test')->first();

        $this->assertNotNull($admin);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(AktifStatus::Aktif, $admin->status);
    }

    public function test_admin_seeder_persists_role_and_status_without_guard_context(): void
    {
        (new AdminUserSeeder)->run();

        $admin = User::where('email', 'admin@futsalbook.test')->first();

        $this->assertNotNull($admin);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(AktifStatus::Aktif, $admin->status);
    }
}
