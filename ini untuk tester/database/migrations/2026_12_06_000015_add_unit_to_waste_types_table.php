<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waste_types', function (Blueprint $table): void {
            $table->string('unit', 20)->default('kg');
        });
    }

    public function down(): void
    {
        Schema::table('waste_types', function (Blueprint $table): void {
            $table->dropColumn('unit');
        });
    }
};
