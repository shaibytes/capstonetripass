<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('inspection_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permit_id')->constrained('permits')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->foreignId('assigned_inspector_id')->nullable()->constrained('inspectors')->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->string('place', 255);
            $table->string('status', 20)->default('assigned');
            $table->foreignId('assigned_by')->constrained('user')->cascadeOnDelete();
            $table->unsignedInteger('round')->default(1);
            $table->foreignId('parent_id')->nullable()->constrained('inspection_schedules')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['assigned_inspector_id', 'scheduled_at']);
            $table->index(['driver_id', 'scheduled_at']);
        });

        Schema::create('inspection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_schedule_id')->unique()->constrained('inspection_schedules')->cascadeOnDelete();
            $table->foreignId('inspector_id')->constrained('inspectors')->cascadeOnDelete();
            $table->string('result', 10);
            $table->text('notes')->nullable();
            $table->json('checklist');
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('inspection_results');
        Schema::dropIfExists('inspection_schedules');
    }
};
