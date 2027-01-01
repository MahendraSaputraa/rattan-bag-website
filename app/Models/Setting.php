<?php

namespace App\Models;

use App\Models\Concerns\CatatAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Setting extends Model
{
    use CatatAktivitas;

    public const CREATED_AT = null;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'updated_at',
    ];

    /**
     * Ambil nilai pengaturan dengan cache agar hemat query.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $value = Cache::rememberForever("setting.{$key}", function () use ($key) {
                return static::query()->where('key', $key)->value('value');
            });

            return $value ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * Simpan nilai pengaturan dan bersihkan cache terkait.
     */
    public static function setValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );

        Cache::forget("setting.{$key}");
    }
}
