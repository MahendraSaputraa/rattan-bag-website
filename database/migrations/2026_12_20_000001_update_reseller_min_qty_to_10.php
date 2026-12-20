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

        DB::table('settings')
            ->where('key', 'reseller_min_qty')
            ->where('value', '9')
            ->update([
                'value' => '10',
                'updated_at' => now(),
            ]);

        Cache::forget('setting.reseller_min_qty');
    }

    public function down(): void
    {
        // Tidak menurunkan kembali minimal unit wholesale ke 9.
    }
};
