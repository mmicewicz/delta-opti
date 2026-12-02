<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Currency::firstOrCreate(
            ['code' => 'PLN'],
            [
                'name' => 'Polski złoty',
                'symbol' => 'zł',
                'is_active' => true,
            ]
        );
    }
}
