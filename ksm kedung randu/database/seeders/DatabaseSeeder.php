<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WasteType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@ksm.local'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
        );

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
