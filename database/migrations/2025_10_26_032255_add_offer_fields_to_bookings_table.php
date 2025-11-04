<?php

use Illuminate\database\Migrations\Migration;
use Illuminate\database\Schema\Blueprint;
use Illuminate\support\Facades\Schema;
use Illuminate\support\Facades\DB; // <-- Import DB facade

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Add columns to track the offer
            $table->foreignId('offered_driver_id')
                  ->nullable()
                  ->after('driver_id') // Place it after the main driver_id
                  ->constrained('drivers')
                  ->nullOnDelete();

            $table->timestamp('offered_at')
                  ->nullable()
                  ->after('offered_driver_id');

            // IMPORTANT: Modify the status column to allow 'offered'
            // This assumes your status column is VARCHAR. Adjust if it's ENUM.
            // Using change() requires doctrine/dbal: composer require doctrine/dbal
            $table->string('status', 25) // Increase length slightly if needed
                  ->default('pending')
                  ->comment('pending, offered, accepted, scheduled, ongoing, completed, cancelled_by_..., rejected, unassigned')
                  ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Drop the foreign key constraint first
             if (DB::getDriverName() !== 'sqlite') { // SQLite doesn't always support dropping foreign keys easily in older versions
                $table->dropForeign(['offered_driver_id']);
             }
            // Drop the columns
            $table->dropColumn(['offered_driver_id', 'offered_at']);

            // Optionally, revert the status column change if desired,
            // though usually not strictly necessary when dropping columns.
            // $table->string('status', 20)->default('pending')->change();
        });
    }
};