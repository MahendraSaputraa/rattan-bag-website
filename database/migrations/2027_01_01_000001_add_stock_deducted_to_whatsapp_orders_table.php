<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_orders', function (Blueprint $table) {
            // Banyaknya stok yang sudah dikurangi oleh penjualan ini
            $table->unsignedInteger('stock_deducted')->default(0)->after('quantity');
        });

        // Produk yang punya catatan pesanan tidak bisa dihapus dari basis data
        Schema::table('whatsapp_orders', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_orders', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('whatsapp_orders', function (Blueprint $table) {
            $table->dropColumn('stock_deducted');
        });
    }
};
