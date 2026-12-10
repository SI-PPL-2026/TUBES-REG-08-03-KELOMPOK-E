<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('waste_transactions')
            ->select('id')
            ->where('direction', 'out')
            ->whereNull('batch_code')
            ->orderBy('id')
            ->chunkById(100, function ($transactions): void {
                foreach ($transactions as $transaction) {
                    DB::table('waste_transactions')
                        ->where('id', $transaction->id)
                        ->update(['batch_code' => 'LEGACY-OUT-'.$transaction->id]);
                }
            });
    }

    public function down(): void
    {
        DB::table('waste_transactions')
            ->where('direction', 'out')
            ->where('batch_code', 'like', 'LEGACY-OUT-%')
            ->update(['batch_code' => null]);
    }
};
