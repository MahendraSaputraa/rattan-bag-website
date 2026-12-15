<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('weight_grams')->nullable()->after('stock');
            $table->string('preorder_lead_time_id', 120)->nullable()->after('weight_grams');
            $table->string('preorder_lead_time_en', 120)->nullable()->after('preorder_lead_time_id');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'weight_grams',
                'preorder_lead_time_id',
                'preorder_lead_time_en',
            ]);
        });
    }
};
