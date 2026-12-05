<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->uuid('visit_token')->unique();
            $table->timestamp('started_at')->index();
            $table->timestamp('last_active_at')->index();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedSmallInteger('page_count')->default(1);
            $table->string('landing_page', 255);
            $table->char('locale', 2)->default('id')->index();
            $table->string('device_type', 20)->default('desktop')->index();
            $table->boolean('is_bot')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
