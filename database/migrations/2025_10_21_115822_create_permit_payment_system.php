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
        // 1. MODIFIES the existing 'permits' table
        Schema::table('permits', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('unpaid')->after('is_open');
        });

        // 2. CREATES the new 'permit_invoices' table
        Schema::create('permit_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permit_id')->constrained('permits')->onDelete('cascade');
            $table->foreignId('driver_id')->constrained('drivers')->onDelete('cascade');
            $table->decimal('total_amount', 10, 2)->default(0.00);
            $table->decimal('amount_paid', 10, 2)->default(0.00);
            $table->decimal('balance', 10, 2)->storedAs('total_amount - amount_paid');
            $table->string('status', 20)->default('unpaid');
            $table->date('due_date')->nullable();
            $table->timestamps();
        });

        // 3. CREATES the new 'permit_invoice_items' table
        Schema::create('permit_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('permit_invoices')->onDelete('cascade');
            $table->string('description');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        // 4. CREATES the new 'permit_payments' table
        Schema::create('permit_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('permit_invoices')->onDelete('cascade');
            $table->foreignId('driver_id')->constrained('drivers')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 50)->default('cash');
            $table->string('official_receipt_number')->nullable()->comment('The O.R. number');
            $table->text('notes')->nullable()->comment('Notes from the treasurer');
            $table->timestamp('paid_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drops tables in reverse order of creation
        Schema::dropIfExists('permit_payments');
        Schema::dropIfExists('permit_invoice_items');
        Schema::dropIfExists('permit_invoices');

        // Reverses the change to the 'permits' table
        Schema::table('permits', function (Blueprint $table) {
            $table->dropColumn('payment_status');
        });
    }
};