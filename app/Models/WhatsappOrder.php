<?php

namespace App\Models;

use App\Models\Concerns\CatatAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WhatsappOrder extends Model
{
    use CatatAktivitas;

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

    protected $attributes = [
        'stock_deducted' => 0,
    ];

    protected $fillable = [
        'product_id',
        'quantity',
        'stock_deducted',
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
            'stock_deducted' => 'integer',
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

    /**
     * Samakan stok produk dengan penjualan ini. Isi 0 untuk mengembalikan stok.
     * Mengembalikan selisih stok yang dikembalikan (positif bila stok bertambah kembali).
     */
    public function aturStok(int $jumlah): int
    {
        return DB::transaction(function () use ($jumlah): int {
            $produk = Product::query()->lockForUpdate()->find($this->product_id);
            $order = self::query()->lockForUpdate()->find($this->getKey());

            if (! $produk || ! $order) {
                return 0;
            }

            $sebelumnya = (int) $order->stock_deducted;
            $tersedia = (int) $produk->stock + $sebelumnya;
            $diambil = min(max(0, $jumlah), $tersedia);

            if ($diambil === $sebelumnya) {
                $this->setAttribute('stock_deducted', $sebelumnya);
                $this->syncOriginalAttribute('stock_deducted');

                return 0;
            }

            $produk->update([
                'stock' => $tersedia - $diambil,
                'stock_updated_at' => now(),
            ]);
            $order->update(['stock_deducted' => $diambil]);
            $this->setAttribute('stock_deducted', $diambil);
            $this->syncOriginalAttribute('stock_deducted');

            return $sebelumnya - $diambil;
        });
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

    public function scopeConfirmedInPeriod(Builder $query, Carbon $start, ?Carbon $end = null): Builder
    {
        $startDate = $start->toDateString();
        $nextDay = $end?->copy()->addDay()->toDateString();
        $endOfDay = $end?->copy()->endOfDay();

        return $query->confirmed()
            ->where(function (Builder $dateQuery) use ($start, $startDate, $nextDay, $endOfDay): void {
                $dateQuery->where(function (Builder $sold) use ($startDate, $nextDay): void {
                    $sold->where('sold_at', '>=', $startDate)
                        ->when($nextDay !== null, fn (Builder $q) => $q->where('sold_at', '<', $nextDay));
                })->orWhere(function (Builder $legacy) use ($start, $endOfDay): void {
                    $legacy->whereNull('sold_at')
                        ->where(function (Builder $fallback) use ($start, $endOfDay): void {
                            $fallback->where(function (Builder $confirmed) use ($start, $endOfDay): void {
                                $confirmed->where('confirmed_at', '>=', $start)
                                    ->when($endOfDay !== null, fn (Builder $q) => $q->where('confirmed_at', '<=', $endOfDay));
                            })->orWhere(function (Builder $created) use ($start, $endOfDay): void {
                                $created->whereNull('confirmed_at')
                                    ->where('created_at', '>=', $start)
                                    ->when($endOfDay !== null, fn (Builder $q) => $q->where('created_at', '<=', $endOfDay));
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
