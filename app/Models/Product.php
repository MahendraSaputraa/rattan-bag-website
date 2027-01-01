<?php

namespace App\Models;

use App\Models\Concerns\CatatAktivitas;
use App\Models\Concerns\HasBilingualAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use CatatAktivitas;
    use HasBilingualAttributes;
    use HasFactory;

    public const MAX_FAVORITES = 6;

    protected $fillable = [
        'category_id',
        'slug',
        'code',
        'name_id',
        'name_en',
        'description_id',
        'description_en',
        'cultural_narrative_id',
        'cultural_narrative_en',
        'price',
        'stock',
        'weight_grams',
        'preorder_lead_time_id',
        'preorder_lead_time_en',
        'stock_updated_at',
        'is_active',
        'is_favorite',
        'favorite_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'weight_grams' => 'integer',
            'stock_updated_at' => 'datetime',
            'is_active' => 'boolean',
            'is_favorite' => 'boolean',
            'favorite_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Product $product): ?bool {
            // Catatan pesanan dan penjualan harus tetap tersimpan
            if ($product->whatsappOrders()->exists()) {
                return false;
            }

            $product->images()->get()->each->delete();

            return null;
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany('sort_order', 'min');
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(PageView::class);
    }

    public function whatsappOrders(): HasMany
    {
        return $this->hasMany(WhatsappOrder::class);
    }

    public function formattedWeight(?string $locale = null): ?string
    {
        if ($this->weight_grams === null || $this->weight_grams <= 0) {
            return null;
        }

        $loc = $locale ?? app()->getLocale();

        if ($this->weight_grams >= 1000) {
            $kg = $this->weight_grams / 1000;
            $decimalSep = $loc === 'id' ? ',' : '.';
            $formatted = rtrim(rtrim(number_format($kg, 2, $decimalSep, ''), '0'), $decimalSep);

            return "{$formatted} kg";
        }

        return $loc === 'en' ? "{$this->weight_grams} g" : "{$this->weight_grams} gram";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFavorite(Builder $query): Builder
    {
        return $query->where('is_favorite', true);
    }

    public function scopeOrderedForFavorites(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN favorite_order IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('favorite_order')
            ->orderByDesc('id');
    }

    public static function hasReachedFavoriteLimit(?int $ignoreProductId = null, bool $lock = false): bool
    {
        return static::query()
            ->where('is_favorite', true)
            ->when($ignoreProductId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreProductId))
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->count() >= self::MAX_FAVORITES;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function formattedPrice(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}
