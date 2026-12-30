<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('total_paid')->nullable()->after('estimated_total');
            $table->date('sold_at')->nullable()->index()->after('confirmed_at');
            $table->string('sales_note', 150)->nullable()->after('sold_at');
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_orders', function (Blueprint $table) {
            $table->dropIndex(['sold_at']);
            $table->dropColumn(['total_paid', 'sold_at', 'sales_note']);
        });
    }
};
