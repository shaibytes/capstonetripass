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
        Schema::table('permits', function (Blueprint $table) {
            // Adds the 'previous_number' column after 'cycle_year'
            // ->nullable() allows it to be empty (for 'new' applications)
            $table->string('previous_number')->nullable()->after('cycle_year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permits', function (Blueprint $table) {
            // Removes the column if you ever need to undo (rollback)
            $table->dropColumn('previous_number');
        });
    }
};