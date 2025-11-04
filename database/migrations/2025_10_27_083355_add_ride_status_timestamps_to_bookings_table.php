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
        Schema::table('bookings', function (Blueprint $table) {
            // Driver clicks "Pick Up Passenger"
            $table->timestamp('en_route_pickup_at')->nullable()->after('accepted_at');
            // Driver clicks "Arrived at Pickup"
            $table->timestamp('arrived_pickup_at')->nullable()->after('en_route_pickup_at');
            // Driver clicks "Arrived at Destination"
            $table->timestamp('arrived_destination_at')->nullable()->after('ongoing_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'en_route_pickup_at',
                'arrived_pickup_at',
                'arrived_destination_at'
            ]);
        });
    }
};