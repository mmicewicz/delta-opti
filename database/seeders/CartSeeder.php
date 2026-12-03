<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CartSeeder extends Seeder
{
    /**
     * Seed 5 carts of anonymous sessions in the default currency, each with
     * a few random products reserved.
     */
    public function run(): void
    {
        $products = Product::all();
        $currency = Currency::query()->where('is_default', true)->first() ?? Currency::factory()->default()->create();

        if ($products->isEmpty()) {
            return;
        }

        Cart::factory(5)
            ->create(['currency_id' => $currency->id])
            ->each(function (Cart $cart) use ($products): void {
                foreach ($products->random(min(3, $products->count())) as $product) {
                    CartItem::factory()->create([
                        'cart_id' => $cart->id,
                        'product_id' => $product->id,
                    ]);
                }
            });
    }
}
