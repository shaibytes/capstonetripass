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
        // 1. Modify the 'bookings' table first
        Schema::table('bookings', function (Blueprint $table) {
            // Drop the 'ride_id' foreign key and column (if it exists)
            // Safety checks added
            if (Schema::hasColumn('bookings', 'ride_id')) {
                 // Attempt to drop foreign key - might fail if name is different or doesn't exist
                 try { $table->dropForeign(['ride_id']); } catch (\Exception $e) { /* Ignore error */ }
                 $table->dropColumn('ride_id');
            }

            // Add new columns for the booking flow
            if (!Schema::hasColumn('bookings', 'driver_id')) { // Add only if not exists
                 $table->foreignId('driver_id')->nullable()->after('passenger_id')->constrained('drivers')->nullOnDelete();
            }
            if (!Schema::hasColumn('bookings', 'pickup_lat')) {
                $table->decimal('pickup_lat', 10, 7)->after('status');
            }
            if (!Schema::hasColumn('bookings', 'pickup_lng')) {
                $table->decimal('pickup_lng', 10, 7)->after('pickup_lat');
            }
             if (!Schema::hasColumn('bookings', 'pickup_address')) {
                 $table->string('pickup_address')->nullable()->after('pickup_lng');
             }
             if (!Schema::hasColumn('bookings', 'dropoff_lat')) {
                 $table->decimal('dropoff_lat', 10, 7)->after('pickup_address');
             }
             if (!Schema::hasColumn('bookings', 'dropoff_lng')) {
                 $table->decimal('dropoff_lng', 10, 7)->after('dropoff_lat');
             }
             if (!Schema::hasColumn('bookings', 'dropoff_address')) {
                 $table->string('dropoff_address')->nullable()->after('dropoff_lng');
             }
             
             // ✨ ADDED: Passenger notes for the driver.
             $table->text('notes')->nullable()->after('dropoff_address');
             // *************************************************

             if (!Schema::hasColumn('bookings', 'distance_km')) {
                 $table->decimal('distance_km', 8, 2)->nullable()->after('dropoff_address');
             }


            // **** ADD scheduled_at COLUMN ****
            if (!Schema::hasColumn('bookings', 'scheduled_at')) {
                 $table->timestamp('scheduled_at')->nullable()->after('distance_km');
            }
            // *******************************
            
            // Assuming 'fare' and 'seats' are added around here if they didn't exist, 
            // but since they are not in the existing if-blocks, I will place payment_method
            // after the last explicit field defined in this section: distance_km or scheduled_at.
            
            // Assuming 'fare' is already in the table or added elsewhere, we'll place it after 'fare'.
            // If 'fare' is NOT present in the schema yet, you must add it or adjust the 'after'.
            
            // 💰 NEW: Payment method column, automatically defaulted to 'cash'.
            if (!Schema::hasColumn('bookings', 'payment_method')) {
                // Placing after a field that is certain to exist (like 'scheduled_at' or 'fare')
                // Using 'string' type with a default is perfect for single option like 'cash'.
                $table->string('payment_method', 20)->default('cash')->after('scheduled_at');
            }
            // ****************************************************************


             if (!Schema::hasColumn('bookings', 'ongoing_at')) {
                 // Check if completed_at exists before adding after it
                 $afterColumn = Schema::hasColumn('bookings', 'completed_at') ? 'completed_at' : 'booked_at'; // Fallback
                 $table->timestamp('ongoing_at')->nullable()->after($afterColumn);
             }
             if (!Schema::hasColumn('bookings', 'cancellation_reason')) {
                 $table->string('cancellation_reason')->nullable()->after('ongoing_at');
             }

            // Rename columns for clarity (handle potential non-existence)
             if (Schema::hasColumn('bookings', 'confirmed_at') && !Schema::hasColumn('bookings', 'accepted_at')) {
                 $table->renameColumn('confirmed_at', 'accepted_at');
             }
             if (Schema::hasColumn('bookings', 'canceled_at') && !Schema::hasColumn('bookings', 'cancelled_at')) {
                 $table->renameColumn('canceled_at', 'cancelled_at');
             }
        });

        // 2. Drop the old 'rides' table as it's no longer needed
        Schema::dropIfExists('rides');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-create 'rides' table (simplified) - Only if it doesn't exist
        if (!Schema::hasTable('rides')) {
            Schema::create('rides', function (Blueprint $table) {
                $table->id();
                // Ensure drivers table exists before adding constraint
                if (Schema::hasTable('drivers')) {
                    $table->foreignId('driver_id')->constrained('drivers');
                } else {
                     $table->unsignedBigInteger('driver_id'); // Fallback if drivers table isn't there yet
                }
                $table->string('origin');
                $table->string('destination');
                $table->timestamp('scheduled_at'); // Note: 'scheduled_at' was also in the old rides table
                $table->string('status', 20)->default('open');
                $table->timestamps();
            });
        }


        // Revert 'bookings' table
        Schema::table('bookings', function (Blueprint $table) {
             // Add ride_id back only if 'rides' table exists and column doesn't exist
             if (Schema::hasTable('rides') && !Schema::hasColumn('bookings', 'ride_id')) {
                 $table->foreignId('ride_id')->nullable()->after('id')->constrained('rides')->cascadeOnDelete();
             }

             // Drop columns added in up(), checking if they exist
             $columnsToDrop = [
                 'driver_id',
                 'pickup_lat',
                 'pickup_lng',
                 'pickup_address',
                 'dropoff_lat',
                 'dropoff_lng',
                 'dropoff_address',
                 'notes', 
                 // 💰 REMOVED: Drop the payment_method column on rollback.
                 'payment_method',
                 'distance_km',
                 'scheduled_at', // <-- Drop the column here
                 'ongoing_at',
                 'cancellation_reason'
             ];
             // Drop foreign key for driver_id if it exists
             if (Schema::hasColumn('bookings', 'driver_id')) {
                 try { $table->dropForeign(['driver_id']); } catch (\Exception $e) {}
             }
             // Drop columns only if they exist
             foreach($columnsToDrop as $column) {
                 if (Schema::hasColumn('bookings', $column)) {
                     $table->dropColumn($column);
                 }
             }


            // Rename columns back (handle potential non-existence)
             if (Schema::hasColumn('bookings', 'accepted_at') && !Schema::hasColumn('bookings', 'confirmed_at')) {
                 $table->renameColumn('accepted_at', 'confirmed_at');
             }
             if (Schema::hasColumn('bookings', 'cancelled_at') && !Schema::hasColumn('bookings', 'canceled_at')) {
                 $table->renameColumn('cancelled_at', 'canceled_at');
             }
        });
    }
};