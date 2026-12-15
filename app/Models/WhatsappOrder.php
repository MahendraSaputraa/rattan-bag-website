<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappOrder extends Model
{
    public const STATUS_PENDING = 'menunggu';

    public const STATUS_CONFIRMED = 'jadi_beli';

    public const STATUS_CANCELLED = 'batal';

    public const SOURCE_DETAIL = 'detail';

    public const SOURCE_CALCULATOR = 'kalkulator';

    protected $fillable = [
        'product_id',
        'quantity',
        'estimated_total',
        'locale',
        'source',
        'status',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'estimated_total' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function formattedEstimatedTotal(): string
    {
        return 'Rp '.number_format($this->estimated_total, 0, ',', '.');
    }
}
