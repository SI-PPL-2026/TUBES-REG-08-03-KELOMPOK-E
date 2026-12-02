<?php

namespace Database\Seeders;

use App\Models\WasteType;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Brongkos keong',
            'Kardus',
            'Dupleks',
            'HVS',
            'Besi',
            'Beling',
        ] as $name) {
            $type = WasteType::withTrashed()->firstOrCreate(['name' => $name], ['is_active' => true]);
            if ($type->trashed()) {
                $type->restore();
            }
        }
    }
}
