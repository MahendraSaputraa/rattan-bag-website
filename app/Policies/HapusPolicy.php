<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Models\WhatsappOrder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dipakai bersama oleh semua data di panel: hanya pemilik yang boleh menghapus.
 */
class HapusPolicy
{
    public function delete(User $user, Model $record): bool
    {
        if (! $user->pemilik()) {
            return false;
        }

        // Produk yang punya catatan pesanan tidak bisa dihapus, cukup dinonaktifkan
        if ($record instanceof Product) {
            $hasOrders = array_key_exists('whatsapp_orders_exists', $record->getAttributes())
                ? (bool) $record->getAttribute('whatsapp_orders_exists')
                : $record->whatsappOrders()->exists();

            if ($hasOrders) {
                return false;
            }
        }

        // Pesanan hanya bisa dihapus setelah berstatus Batal
        if ($record instanceof WhatsappOrder && $record->status !== WhatsappOrder::STATUS_CANCELLED) {
            return false;
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->pemilik();
    }
}
