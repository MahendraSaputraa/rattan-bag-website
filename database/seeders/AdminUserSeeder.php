<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@balibelihandycraft.id')],
            [
                'name' => env('ADMIN_NAME', 'Admin BaliBeli Handycraft'),
                'password' => env('ADMIN_PASSWORD', 'AdminRotan2026!'),
                'is_admin' => true,
                'role' => User::ROLE_OWNER,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
