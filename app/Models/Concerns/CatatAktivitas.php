<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

trait CatatAktivitas
{
    public static function bootCatatAktivitas(): void
    {
        static::created(fn (self $m) => $m->catat('Menambah', $m->getAttributes()));
        static::updated(fn (self $m) => $m->catat('Mengubah', $m->getChanges()));
        static::deleted(fn (self $m) => $m->catat('Menghapus', $m->getAttributes()));
    }

    /**
     * @param  array<string, mixed>  $kolom
     */
    protected function catat(string $aksi, array $kolom): void
    {
        $admin = auth()->user();

        // Hanya tindakan admin aktif yang dicatat, bukan pesanan atau testimoni dari pembeli
        if (! $admin?->adminAktif()) {
            return;
        }

        $abaikan = ['id', 'created_at', 'updated_at', 'remember_token', 'email_verified_at',
            'stock_updated_at', 'stock_deducted', 'confirmed_at', 'consented_at'];
        $rincian = [];

        foreach ($kolom as $nama => $nilai) {
            if (in_array($nama, $abaikan, true)) {
                continue;
            }

            $rincian[$nama] = match (true) {
                $nama === 'password' => $aksi === 'Menambah' ? [null, '(diatur)'] : ['(rahasia)', '(diganti)'],
                $aksi === 'Menambah' => [null, $this->teks($nama, $nilai)],
                $aksi === 'Menghapus' => [$this->teks($nama, $nilai), null],
                default => [$this->teks($nama, $this->getRawOriginal($nama)), $this->teks($nama, $nilai)],
            };
        }

        if ($rincian === []) {
            return;
        }

        $namaData = $this->getAttribute('name_id') ?? $this->getAttribute('buyer_name')
            ?? $this->getAttribute('name') ?? $this->getAttribute('key')
            ?? Product::query()->whereKey($this->getAttribute('product_id'))->value('name_id');

        ActivityLog::query()->create([
            'user_id' => $admin->getKey(),
            'user_name' => $admin->name,
            'action' => $aksi,
            'subject_type' => class_basename($this),
            'subject_id' => (string) $this->getKey(),
            'subject_name' => Str::limit((string) $namaData, 190),
            'details' => $rincian,
        ]);
    }

    private function teks(string $kolom, mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return match (true) {
            $this->hasCast($kolom, 'boolean') => $nilai ? 'Ya' : 'Tidak',
            in_array($kolom, ['price', 'estimated_total', 'total_paid'], true) => 'Rp '.number_format((float) $nilai, 0, ',', '.'),
            $kolom === 'category_id' => Category::query()->whereKey($nilai)->value('name_id') ?? (string) $nilai,
            $kolom === 'product_id' => Product::query()->whereKey($nilai)->value('name_id') ?? (string) $nilai,
            $kolom === 'sold_at' => substr((string) $nilai, 0, 10),
            default => Str::limit(is_scalar($nilai) ? (string) $nilai : (string) json_encode($nilai), 200),
        };
    }
}
