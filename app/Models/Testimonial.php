<?php

namespace App\Models;

use App\Models\Concerns\CatatAktivitas;
use App\Models\Concerns\HasBilingualAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Testimonial extends Model
{
    use CatatAktivitas;
    use HasBilingualAttributes;

    public const STATUS_PENDING = 'menunggu';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'buyer_name',
        'buyer_role_id',
        'buyer_role_en',
        'content_id',
        'content_en',
        'rating',
        'is_active',
        'sort_order',
        'status',
        'product_id',
        'photos',
        'consented_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'photos' => 'array',
            'consented_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (Testimonial $testimoni): void {
            if (! $testimoni->wasChanged('photos')) {
                return;
            }

            $original = $testimoni->getOriginal('photos');
            $oldPhotos = is_array($original)
                ? $original
                : (is_string($original) ? (json_decode($original, true) ?? []) : []);
            $currentPhotos = is_array($testimoni->photos) ? $testimoni->photos : [];
            $removed = array_values(array_filter(
                array_diff($oldPhotos, $currentPhotos),
                static fn (mixed $path): bool => is_string($path) && $path !== ''
            ));

            if ($removed !== []) {
                Storage::disk('public')->delete($removed);
            }
        });

        static::deleted(function (Testimonial $testimoni): void {
            $photos = array_values(array_filter(
                is_array($testimoni->photos) ? $testimoni->photos : [],
                static fn (mixed $path): bool => is_string($path) && $path !== ''
            ));

            if ($photos !== []) {
                Storage::disk('public')->delete($photos);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->latest();
    }
}
