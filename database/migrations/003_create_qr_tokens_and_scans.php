<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->unique()->constrained('drivers')->cascadeOnDelete();
            $table->uuid('token')->unique();
            $table->text('payload')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('qr_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->uuid('qr_token');
            $table->foreignId('scanned_by_user_id')->nullable()->constrained('user')->nullOnDelete();
            $table->string('scanned_by_role', 20)->nullable();
            $table->timestamp('scanned_at')->useCurrent();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'scanned_at']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('qr_scans');
        Schema::dropIfExists('qr_tokens');
    }
};
