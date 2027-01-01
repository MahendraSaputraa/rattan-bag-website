<?php

namespace App\Models;

use App\Models\Concerns\CatatAktivitas;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'is_admin', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use CatatAktivitas, HasFactory, Notifiable;

    public const ROLE_OWNER = 'pemilik';

    public const ROLE_ADMIN = 'admin';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_ADMIN,
        'is_active' => true,
    ];

    public function adminAktif(): bool
    {
        return $this->is_admin && $this->is_active;
    }

    /**
     * Hanya akun admin aktif yang diizinkan mengakses panel Filament (/admin).
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->adminAktif();
    }

    public function pemilik(): bool
    {
        return $this->adminAktif() && $this->role === self::ROLE_OWNER;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
