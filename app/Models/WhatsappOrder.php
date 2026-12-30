<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class WhatsappOrder extends Model
{
    public const STATUS_PENDING = 'menunggu';

    public const STATUS_CONFIRMED = 'jadi_beli';

    public const STATUS_CANCELLED = 'batal';

    public const SOURCE_DETAIL = 'detail';

    public const SOURCE_CALCULATOR = 'kalkulator';

    public const SOURCE_CART = 'keranjang';

    public const SOURCE_STORE = 'toko';

    public const SOURCE_WHATSAPP = 'whatsapp';

    public const SOURCE_INSTAGRAM = 'instagram';

    public const SOURCE_OTHER = 'lainnya';

    protected $fillable = [
        'product_id',
        'quantity',
        'estimated_total',
        'total_paid',
        'sold_at',
        'sales_note',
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
            'total_paid' => 'integer',
            'sold_at' => 'date',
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

    public function scopeConfirmedInPeriod(Builder $query, Carbon $start): Builder
    {
        $startDate = $start->toDateString();

        return $query->confirmed()
            ->where(function (Builder $dateQuery) use ($start, $startDate): void {
                $dateQuery->where('sold_at', '>=', $startDate)
                    ->orWhere(function (Builder $legacy) use ($start): void {
                        $legacy->whereNull('sold_at')
                            ->where(function (Builder $fallback) use ($start): void {
                                $fallback->where('confirmed_at', '>=', $start)
                                    ->orWhere(function (Builder $created) use ($start): void {
                                        $created->whereNull('confirmed_at')
                                            ->where('created_at', '>=', $start);
                                    });
                            });
                    });
            });
    }

    public function formattedEstimatedTotal(): string
    {
        return 'Rp '.number_format($this->estimated_total, 0, ',', '.');
    }

    public function formattedTotalPaid(): ?string
    {
        if ($this->total_paid === null) {
            return null;
        }

        return 'Rp '.number_format($this->total_paid, 0, ',', '.');
    }

    /**
     * @return array<string, string>
     */
    public static function manualSourceOptions(): array
    {
        return [
            self::SOURCE_STORE => 'Toko / tatap muka',
            self::SOURCE_WHATSAPP => 'WhatsApp langsung',
            self::SOURCE_INSTAGRAM => 'Instagram',
            self::SOURCE_OTHER => 'Lainnya',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sourceFilterOptions(): array
    {
        return [
            self::SOURCE_DETAIL => 'Detail Produk',
            self::SOURCE_CALCULATOR => 'Kalkulator',
            self::SOURCE_CART => 'Keranjang',
            self::SOURCE_STORE => 'Toko',
            self::SOURCE_WHATSAPP => 'WhatsApp Langsung',
            self::SOURCE_INSTAGRAM => 'Instagram',
            self::SOURCE_OTHER => 'Lainnya',
        ];
    }

    public static function sourceLabel(string $source): string
    {
        return self::sourceFilterOptions()[$source] ?? 'Detail Produk';
    }
}
