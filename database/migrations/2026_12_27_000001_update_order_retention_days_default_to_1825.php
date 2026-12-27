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

        $exists = DB::table('settings')
            ->where('key', 'order_retention_days')
            ->exists();

        if (! $exists) {
            DB::table('settings')->insert([
                'key' => 'order_retention_days',
                'value' => '1825',
                'updated_at' => now(),
            ]);
        } else {
            DB::table('settings')
                ->where('key', 'order_retention_days')
                ->where('value', '730')
                ->update([
                    'value' => '1825',
                    'updated_at' => now(),
                ]);
        }

        Cache::forget('setting.order_retention_days');
    }

    public function down(): void
    {
        // Tidak menurunkan kembali masa simpan data pesanan.
    }
};
