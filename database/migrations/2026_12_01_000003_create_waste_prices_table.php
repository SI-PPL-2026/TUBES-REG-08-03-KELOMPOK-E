<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('waste_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('buy_price', 12, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->date('effective_from');
            $table->timestamps();
            $table->unique(['waste_type_id', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_prices');
    }
};
