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

        $minQtyThreshold = max(1, (int) Setting::getValue('reseller_min_qty', 10));
        $discountPercent = max(0.0, min(99.0, (float) Setting::getValue('reseller_discount_percent', 20)));

        $isResellerTier = $quantity >= $minQtyThreshold;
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

    /**
     * Hitung estimasi harga untuk satu atau beberapa model produk (boleh campur model).
     *
     * @param  array<int, array{product_id: int, product_name: string, product_code?: ?string, unit_price: int, quantity: int}>  $items
     * @return array{
     *     items: array<int, array{product_id: int, product_name: string, product_code: ?string, unit_price: int, effective_unit_price: int, quantity: int, normal_subtotal: int, discount_amount: int, estimated_total: int}>,
     *     total_quantity: int,
     *     min_qty_threshold: int,
     *     normal_max_qty: int,
     *     discount_percent: float,
     *     is_reseller_tier: bool,
     *     remaining_for_wholesale: int,
     *     normal_subtotal: int,
     *     discount_amount: int,
     *     total_estimate: int
     * }
     */
    public function calculateMultiple(array $items): array
    {
        if (empty($items)) {
            throw new InvalidArgumentException('At least one item is required.');
        }

        $minQtyThreshold = max(1, (int) Setting::getValue('reseller_min_qty', 10));
        $discountPercent = max(0.0, min(99.0, (float) Setting::getValue('reseller_discount_percent', 20)));

        $totalQuantity = 0;
        foreach ($items as $item) {
            $qty = (int) ($item['quantity'] ?? 0);
            if ($qty < 1) {
                throw new InvalidArgumentException('Quantity must be at least 1.');
            }
            $totalQuantity += $qty;
        }

        $isResellerTier = $totalQuantity >= $minQtyThreshold;
        $remainingForWholesale = max(0, $minQtyThreshold - $totalQuantity);

        $computedItems = [];
        $normalSubtotal = 0;
        $totalEstimate = 0;

        foreach ($items as $item) {
            $unitPrice = (int) $item['unit_price'];
            $qty = (int) $item['quantity'];
            $itemNormalSubtotal = $unitPrice * $qty;

            if ($isResellerTier && $discountPercent > 0) {
                $itemTotal = (int) round($itemNormalSubtotal * (1 - ($discountPercent / 100)));
                $effectiveUnitPrice = (int) round($unitPrice * (1 - ($discountPercent / 100)));
            } else {
                $itemTotal = $itemNormalSubtotal;
                $effectiveUnitPrice = $unitPrice;
            }

            $computedItems[] = [
                'product_id' => (int) $item['product_id'],
                'product_name' => (string) $item['product_name'],
                'product_code' => isset($item['product_code']) ? (string) $item['product_code'] : null,
                'unit_price' => $unitPrice,
                'effective_unit_price' => $effectiveUnitPrice,
                'quantity' => $qty,
                'normal_subtotal' => $itemNormalSubtotal,
                'discount_amount' => $itemNormalSubtotal - $itemTotal,
                'estimated_total' => $itemTotal,
            ];

            $normalSubtotal += $itemNormalSubtotal;
            $totalEstimate += $itemTotal;
        }

        return [
            'items' => $computedItems,
            'total_quantity' => $totalQuantity,
            'min_qty_threshold' => $minQtyThreshold,
            'normal_max_qty' => max(1, $minQtyThreshold - 1),
            'discount_percent' => $discountPercent,
            'is_reseller_tier' => $isResellerTier,
            'remaining_for_wholesale' => $remainingForWholesale,
            'normal_subtotal' => $normalSubtotal,
            'discount_amount' => $normalSubtotal - $totalEstimate,
            'total_estimate' => $totalEstimate,
        ];
    }
}
