<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // ... in database/migrations/xxxx_xx_xx_xxxxxx_add_sex_to_inspectors_table.php

public function up()
{
    Schema::table('inspectors', function (Blueprint $table) {
        $table->string('sex')->nullable()->after('address'); // You can change 'after'
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inspectors', function (Blueprint $table) {
            //
        });
    }
};
