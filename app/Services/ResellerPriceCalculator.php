<?php

namespace App\Services;

use App\Models\Setting;
use InvalidArgumentException;

class ResellerPriceCalculator
{
    /**
     * Hitung estimasi harga berdasarkan batas jumlah & persentase diskon dari tabel settings.
     *
     * @return array{
     *     unit_price: int,
     *     effective_unit_price: int,
     *     quantity: int,
     *     min_qty_threshold: int,
     *     discount_percent: float,
     *     is_reseller_tier: bool,
     *     normal_subtotal: int,
     *     discount_amount: int,
     *     total_estimate: int
     * }
     */
    public function calculate(int $unitPrice, int $quantity): array
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        $minQtyThreshold = max(1, (int) Setting::getValue('reseller_min_qty', 20));
        $discountPercent = max(0.0, min(99.0, (float) Setting::getValue('reseller_discount_percent', 15)));

        $isResellerTier = $quantity > $minQtyThreshold;
        $normalSubtotal = $unitPrice * $quantity;

        if ($isResellerTier && $discountPercent > 0) {
            $totalEstimate = (int) round($normalSubtotal * (1 - ($discountPercent / 100)));
            $effectiveUnitPrice = (int) round($unitPrice * (1 - ($discountPercent / 100)));
        } else {
            $totalEstimate = $normalSubtotal;
            $effectiveUnitPrice = $unitPrice;
        }

        $discountAmount = $normalSubtotal - $totalEstimate;

        return [
            'unit_price' => $unitPrice,
            'effective_unit_price' => $effectiveUnitPrice,
            'quantity' => $quantity,
            'min_qty_threshold' => $minQtyThreshold,
            'discount_percent' => $discountPercent,
            'is_reseller_tier' => $isResellerTier,
            'normal_subtotal' => $normalSubtotal,
            'discount_amount' => $discountAmount,
            'total_estimate' => $totalEstimate,
        ];
    }
}
