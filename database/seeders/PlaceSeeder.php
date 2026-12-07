<?php

namespace Database\Seeders;

use App\Models\Place;
use Illuminate\Database\Seeder;

class PlaceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Place::firstOrCreate(
            ['name' => 'Magazyn Warszawa'],
            [
                'address' => 'ul. Marszałkowska 100',
                'city' => 'Warszawa',
                'postal_code' => '00-026',
                'country' => 'Polska',
                'phone' => '+48 22 123 45 67',
                'email' => 'warszawa@example.com',
                'is_default' => true,
            ]
        );

        Place::firstOrCreate(
            ['name' => 'Magazyn Kraków'],
            [
                'address' => 'ul. Floriańska 15',
                'city' => 'Kraków',
                'postal_code' => '31-019',
                'country' => 'Polska',
                'phone' => '+48 12 765 43 21',
                'email' => 'krakow@example.com',
            ]
        );
    }
}
