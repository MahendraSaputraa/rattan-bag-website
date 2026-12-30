<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            // Testimoni lama yang diisi admin otomatis berstatus disetujui
            $table->string('status', 20)->default('disetujui')->index();
            $table->foreignId('product_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->json('photos')->nullable();
            $table->timestamp('consented_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['status', 'photos', 'consented_at']);
        });
    }
};
