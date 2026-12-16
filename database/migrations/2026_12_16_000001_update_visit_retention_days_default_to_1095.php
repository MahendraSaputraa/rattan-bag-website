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
            ->where('key', 'visit_retention_days')
            ->where('value', '365')
            ->update([
                'value' => '1095',
                'updated_at' => now(),
            ]);

        Cache::forget('setting.visit_retention_days');
    }

    public function down(): void
    {
        // Tidak menurunkan kembali masa simpan riwayat kunjungan.
    }
};
