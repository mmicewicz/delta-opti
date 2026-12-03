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
                'is_default' => ! Currency::query()->where('is_default', true)->exists(),
            ]
        );

        Currency::firstOrCreate(
            ['code' => 'EUR'],
            [
                'name' => 'Euro',
                'symbol' => '€',
                'is_active' => true,
            ]
        );

        Currency::firstOrCreate(
            ['code' => 'USD'],
            [
                'name' => 'Dolar amerykański',
                'symbol' => '$',
                'is_active' => true,
            ]
        );
    }
}
