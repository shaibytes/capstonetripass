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
        Schema::table('ride_feedback', function (Blueprint $table) {
            // Add the new column after 'report_details'
            $table->string('report_status', 20)->default('new')->after('report_details');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ride_feedback', function (Blueprint $table) {
            // Ensure the column exists before trying to drop it, good practice
            if (Schema::hasColumn('ride_feedback', 'report_status')) {
               $table->dropColumn('report_status');
            }
        });
    }
};