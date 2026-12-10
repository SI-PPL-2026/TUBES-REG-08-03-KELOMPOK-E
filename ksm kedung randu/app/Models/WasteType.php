<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class WasteType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'is_active',
        'unit',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getCodeAttribute(): string
    {
        return 'JS-'.str_pad((string) $this->getKey(), 3, '0', STR_PAD_LEFT);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(WastePrice::class);
    }

    public function priceAt(CarbonInterface|string|null $date = null): ?WastePrice
    {
        $effectiveDate = $date instanceof CarbonInterface
            ? $date->toDateString()
            : ($date ?? today()->toDateString());

        return $this->prices()
            ->whereDate('effective_from', '<=', $effectiveDate)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    public function currentPrice(): HasOne
    {
        return $this->hasOne(WastePrice::class)->ofMany(
            ['effective_from' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereDate('effective_from', '<=', today()->toDateString()),
        );
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WasteTransaction::class);
    }
}
