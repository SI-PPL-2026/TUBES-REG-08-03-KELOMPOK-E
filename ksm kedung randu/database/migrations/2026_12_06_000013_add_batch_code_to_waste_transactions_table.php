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
            $table->string('batch_code', 50)->nullable()->index();
        });

        DB::table('waste_transactions')
            ->where('direction', 'in')
            ->whereNull('batch_code')
            ->orderBy('id')
            ->chunkById(100, function ($transactions): void {
                foreach ($transactions as $transaction) {
                    DB::table('waste_transactions')
                        ->where('id', $transaction->id)
                        ->update(['batch_code' => 'LEGACY-'.$transaction->id]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table): void {
            $table->dropIndex(['batch_code']);
            $table->dropColumn('batch_code');
        });
    }
};
