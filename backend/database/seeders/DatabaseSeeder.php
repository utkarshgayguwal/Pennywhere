<?php

namespace Database\Seeders;

use App\Enums\Role as RoleName;
use App\Models\Bank;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Shared data the app cannot run without. Safe to run again at any time.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleName::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        foreach ([
            'sbi' => 'State Bank of India',
            'indusind' => 'IndusInd Bank',
            'airtel' => 'Airtel Payments Bank',
        ] as $key => $name) {
            Bank::firstOrCreate(['parser_key' => $key], ['name' => $name]);
        }
    }
}
