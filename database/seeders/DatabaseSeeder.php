<?php

namespace Database\Seeders;

use App\Enums\CacheTag;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. The seeders write past the actions,
     * so everything the shop cached from the previous data is flushed.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call([
            CurrencySeeder::class,
            TaxSeeder::class,
            PlaceSeeder::class,
            PaymentMethodSeeder::class,
            CarrierSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            CartSeeder::class,
            OrderSeeder::class,
        ]);

        foreach (CacheTag::cases() as $tag) {
            $tag->flush();
        }
    }
}
