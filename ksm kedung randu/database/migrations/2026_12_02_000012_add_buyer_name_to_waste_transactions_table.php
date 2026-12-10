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
            $table->string('buyer_name', 150)->nullable();
        });

        $hasInvoices = Schema::hasTable('sales_invoices')
            && Schema::hasColumn('waste_transactions', 'invoice_id');

        $columns = ['id', 'customer_id'];
        if ($hasInvoices) {
            $columns[] = 'invoice_id';
        }

        DB::table('waste_transactions')
            ->select($columns)
            ->where('direction', 'out')
            ->whereNull('buyer_name')
            ->orderBy('id')
            ->chunkById(100, function ($transactions) use ($hasInvoices): void {
                foreach ($transactions as $transaction) {
                    $name = null;
                    if ($hasInvoices && $transaction->invoice_id) {
                        $name = DB::table('sales_invoices')
                            ->where('id', $transaction->invoice_id)
                            ->value('buyer_name');
                    }
                    if (! $name && $transaction->customer_id) {
                        $name = DB::table('customers')
                            ->where('id', $transaction->customer_id)
                            ->value('name');
                    }

                    if ($name) {
                        DB::table('waste_transactions')
                            ->where('id', $transaction->id)
                            ->update(['buyer_name' => $name]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('waste_transactions', function (Blueprint $table): void {
            $table->dropColumn('buyer_name');
        });
    }
};
