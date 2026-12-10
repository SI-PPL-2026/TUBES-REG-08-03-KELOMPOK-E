<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('waste_type_id')->constrained()->restrictOnDelete();
            $table->decimal('weight_kg', 10, 3);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_percent', 5, 2);
            $table->decimal('gross_amount', 14, 2);
            $table->decimal('discount_amount', 14, 2);
            $table->decimal('net_amount', 14, 2);
            $table->date('transaction_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['transaction_date', 'waste_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_transactions');
    }
};
