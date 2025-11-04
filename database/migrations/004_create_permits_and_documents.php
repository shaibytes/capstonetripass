<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->string('type', 10); 
            $table->string('status', 32)->default('pending');
            $table->unsignedSmallInteger('cycle_year');
            $table->string('permit_number')->unique()->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('rejection_reason', 2000)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('user')->nullOnDelete();
            $table->boolean('is_open')->default(true);
            $table->timestamps();

            $table->index(['driver_id', 'status']);
            $table->index(['driver_id', 'cycle_year']);
            $table->unique(['driver_id', 'is_open']);
        });

        try {
            DB::statement("
                ALTER TABLE permits
                ADD CONSTRAINT chk_verified_requires_number_and_expiry
                CHECK (verified_at IS NULL OR (permit_number IS NOT NULL AND expiry_date IS NOT NULL))
            ");
        } catch (\Throwable $e) {}

        Schema::create('permit_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permit_id')->constrained('permits')->cascadeOnDelete();
            $table->string('doc_type', 64);
            $table->string('path');
            $table->string('mime', 64);
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->constrained('user')->cascadeOnDelete();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();

            $table->index(['permit_id', 'doc_type']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('permit_documents');
        try { DB::statement("ALTER TABLE permits DROP CONSTRAINT chk_verified_requires_number_and_expiry"); } catch (\Throwable $e) {}
        Schema::dropIfExists('permits');
    }
};
