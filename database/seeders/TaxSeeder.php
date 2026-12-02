<?php

namespace Database\Seeders;

use App\Models\Tax;
use Illuminate\Database\Seeder;

class TaxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([0, 5, 8, 23] as $rate) {
            Tax::firstOrCreate(
                ['rate' => $rate],
                ['name' => "{$rate}%"]
            );
        }
    }
}
