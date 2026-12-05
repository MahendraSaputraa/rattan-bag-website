<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase7AdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_admin_command_creates_admin_with_hashed_password(): void
    {
        $this->artisan('app:create-admin', [
            'email' => 'owner@balibelihandycraft.id',
            'name' => 'Pemilik Bali Beli',
            '--password' => 'KuatRotan2026!',
        ])->assertSuccessful();

        $user = User::query()->where('email', 'owner@balibelihandycraft.id')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check('KuatRotan2026!', $user->password));
    }

    public function test_create_admin_command_rejects_short_password(): void
    {
        $this->artisan('app:create-admin', [
            'email' => 'owner@balibelihandycraft.id',
            '--password' => '1234',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'owner@balibelihandycraft.id']);
    }
}
