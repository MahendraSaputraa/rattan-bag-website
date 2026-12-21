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

        DB::table('settings')->insertOrIgnore([
            'key' => 'order_retention_days',
            'value' => '730',
            'updated_at' => now(),
        ]);

        Cache::forget('setting.order_retention_days');
    }

    public function down(): void
    {
        // Tidak menghapus pengaturan masa simpan data pesanan.
    }
};
