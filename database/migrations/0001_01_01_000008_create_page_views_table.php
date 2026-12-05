<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('page_url', 255);
            $table->timestamp('viewed_at')->index();
            $table->unsignedInteger('duration_seconds')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
