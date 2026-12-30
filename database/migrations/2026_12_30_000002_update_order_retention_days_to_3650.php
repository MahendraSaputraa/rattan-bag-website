<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $existing = DB::table('settings')
            ->where('key', 'order_retention_days')
            ->first();

        if (! $existing) {
            DB::table('settings')->insert([
                'key' => 'order_retention_days',
                'value' => '3650',
                'updated_at' => now(),
            ]);
        } elseif ((int) $existing->value < 3650) {
            DB::table('settings')
                ->where('key', 'order_retention_days')
                ->update([
                    'value' => '3650',
                    'updated_at' => now(),
                ]);
        }

        Cache::forget('setting.order_retention_days');
    }

    public function down(): void
    {
        // Tidak menurunkan kembali masa simpan data pesanan dan penjualan di bawah 10 tahun.
    }
};
