<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasBilingualAttributes;
    use HasFactory;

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
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'weight_grams' => 'integer',
            'stock_updated_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Product $product): void {
            $product->images()->get()->each->delete();
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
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

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function formattedPrice(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}
