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
                'name' => env('ADMIN_NAME', 'Admin Bali Beli Handycraft'),
                'password' => env('ADMIN_PASSWORD', 'AdminRotan2026!'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
