<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {email : Email akun admin pemilik toko}
        {name=Admin BaliBeli Handycraft : Nama tampilan admin}
        {--password= : Kata sandi minimal 8 karakter (opsional, akan diminta interaktif jika kosong)}';

    protected $description = 'Buat atau perbarui akun admin panel Filament untuk lingkungan produksi tanpa password bawaan.';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name = (string) $this->argument('name');
        $password = $this->option('password');

        if (! is_string($password) || $password === '') {
            $password = (string) $this->secret('Masukkan kata sandi admin (minimal 8 karakter)');
        }

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            [
                'email' => ['required', 'email', 'max:150'],
                'name' => ['required', 'string', 'max:100'],
                'password' => ['required', 'string', 'min:8'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_admin' => true,
                'role' => User::ROLE_OWNER,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $this->info("Akun admin {$user->email} berhasil disiapkan untuk panel /admin.");

        return self::SUCCESS;
    }
}
