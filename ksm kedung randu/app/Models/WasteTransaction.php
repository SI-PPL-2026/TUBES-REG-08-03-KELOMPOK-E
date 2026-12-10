<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WasteTransaction extends Model
{
    protected $fillable = [
        'customer_id',
        'direction',
        'batch_code',
        'supplier_name',
        'buyer_name',
        'waste_type_id',
        'waste_type_name',
        'weight_kg',
        'unit_price',
        'discount_percent',
        'gross_amount',
        'discount_amount',
        'net_amount',
        'transaction_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'gross_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class)->withTrashed();
    }
}
