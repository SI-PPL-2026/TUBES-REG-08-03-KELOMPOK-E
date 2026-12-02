<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table): void {
            $table->string('direction', 10)->default('out')->index();
            $table->string('supplier_name', 150)->nullable();
            $table->string('waste_type_name', 100)->nullable();
        });

        DB::table('waste_transactions')
            ->whereNull('waste_type_name')
            ->update([
                'waste_type_name' => DB::raw('(SELECT name FROM waste_types WHERE waste_types.id = waste_transactions.waste_type_id)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table): void {
            $table->dropIndex(['direction']);
            $table->dropColumn(['direction', 'supplier_name', 'waste_type_name']);
        });
    }
};
