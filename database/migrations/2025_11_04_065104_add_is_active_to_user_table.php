<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 🚨 CRITICAL: The table name must be 'user'
        Schema::table('user', function (Blueprint $table) { 
            // Add a boolean column, default to true (active)
            $table->boolean('is_active')->default(true)->after('remember_token'); 
        });
    }

    public function down(): void
    {
        // 🚨 CRITICAL: The table name must be 'user'
        Schema::table('user', function (Blueprint $table) { 
            $table->dropColumn('is_active');
        });
    }
};

