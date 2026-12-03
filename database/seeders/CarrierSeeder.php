<?php

namespace Database\Seeders;

use App\Models\Carrier;
use Illuminate\Database\Seeder;

class CarrierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['InPost', 'DPD'] as $name) {
            Carrier::firstOrCreate(
                ['name' => $name],
                [
                    'logo_url' => 'https://placehold.co/160x48?text='.$name,
                    'is_active' => true,
                ]
            );
        }
    }
}
