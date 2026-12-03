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
        Schema::create('rent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->string('billing_cycle', 7)->index(); // YYYY-MM
            $table->date('due_date')->index();
            $table->decimal('amount_due', 10, 2);
            $table->enum('status', ['Pending', 'Partial', 'Paid', 'Overdue'])->default('Pending')->index();
            $table->timestamps();

            $table->unique(['tenant_id', 'billing_cycle'], 'rent_records_tenant_cycle_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rent_records');
    }
};
