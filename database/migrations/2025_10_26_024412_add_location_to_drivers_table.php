<?php

use Illuminate\database\Migrations\Migration;
use Illuminate\database\Schema\Blueprint;
use Illuminate\support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            // Add nullable columns for last known location
            $table->decimal('last_known_lat', 10, 7)->nullable()->after('available');
            $table->decimal('last_known_lng', 10, 7)->nullable()->after('last_known_lat');
            $table->timestamp('location_updated_at')->nullable()->after('last_known_lng');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['last_known_lat', 'last_known_lng', 'location_updated_at']);
        });
    }
};