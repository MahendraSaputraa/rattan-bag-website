<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->after('is_admin');
            $table->boolean('is_active')->default(true)->after('role');
        });

        // Akun admin yang sudah ada menjadi pemilik
        DB::table('users')->where('is_admin', true)->update(['role' => 'pemilik']);

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('action', 20)->index();
            $table->string('subject_type', 60);
            // Teks, karena tabel settings memakai kunci berupa teks
            $table->string('subject_id', 100)->nullable();
            $table->string('subject_name', 200)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
