<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->text('message');
            $table->string('status', 20)->default('new')->comment('e.g., new, replied, archived');
            $table->timestamp('replied_at')->nullable();
            // Assuming 'user' table holds admin accounts. Adjust if your admin table is different.
            $table->foreignId('replied_by')->nullable()->constrained('user')->onDelete('set null');
            $table->timestamps(); // Adds created_at and updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};