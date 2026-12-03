<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Przelewy24', 'PayU'] as $name) {
            PaymentMethod::firstOrCreate(
                ['name' => $name],
                [
                    'logo_url' => 'https://placehold.co/160x48?text='.$name,
                    'is_active' => true,
                ]
            );
        }
    }
}
