<?php

namespace Database\Seeders;

use App\Models\Place;
use Illuminate\Database\Seeder;

class PlaceSeeder extends Seeder
{
    /**
     * Seed the Warsaw and Kraków places. Warsaw becomes the default place,
     * the one orders take their units from first, unless another place is
     * the default already; this also holds when the places were seeded
     * before the default place existed.
     */
    public function run(): void
    {
        $warsaw = Place::firstOrCreate(
            ['name' => 'Magazyn Warszawa'],
            [
                'address' => 'ul. Marszałkowska 100',
                'city' => 'Warszawa',
                'postal_code' => '00-026',
                'country' => 'Polska',
                'phone' => '+48 22 123 45 67',
                'email' => 'warszawa@example.com',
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

        if (! Place::query()->where('is_default', true)->exists()) {
            $warsaw->update(['is_default' => true]);
        }
    }
}
