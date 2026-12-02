<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WastePrice extends Model
{
    protected $fillable = ['waste_type_id', 'buy_price', 'discount_percent', 'effective_from'];

    protected function casts(): array
    {
        return [
            'buy_price' => 'decimal:2',
            'discount_percent' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    public function wasteType(): BelongsTo
    {
        return $this->belongsTo(WasteType::class);
    }
}
