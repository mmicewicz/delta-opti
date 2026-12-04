<?php

namespace Database\Seeders;

use App\Helpers\OrderNumber;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Currency;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CartSeeder extends Seeder
{
    /**
     * Seed 5 carts of anonymous sessions in the default currency, each with
     * a few random products reserved. The numbers are given here, as the
     * seeders run without the model events that number carts.
     */
    public function run(): void
    {
        $products = Product::all();
        $currency = Currency::query()->where('is_default', true)->first() ?? Currency::factory()->default()->create();

        if ($products->isEmpty()) {
            return;
        }

        foreach (range(1, 5) as $ignored) {
            $cart = Cart::factory()->create([
                'currency_id' => $currency->id,
                'number' => OrderNumber::forCart(now()),
            ]);

            foreach ($products->random(min(3, $products->count())) as $product) {
                CartItem::factory()->create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                ]);
            }
        }
    }
}
