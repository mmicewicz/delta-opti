<?php

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Place;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\Tax;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the products index page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index'));

    $response->assertOk();
});

test('guests cannot access products', function () {
    $response = $this->get(route('admin.products.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users cannot access products', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('products can be searched by name or sku', function (string $search, string $expectedSku) {
    $user = User::factory()->create();
    Product::factory()->create(['name' => 'Wireless keyboard', 'sku' => 'KBD-00001']);
    Product::factory()->create(['name' => 'Gaming mouse', 'sku' => 'MSE-00002']);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index', ['search' => $search]));

    $response->assertInertia(fn (Assert $page) => $page
        ->component('admin/products/Index')
        ->has('products.data', 1)
        ->where('products.data.0.sku', $expectedSku)
    );
})->with([
    'by name' => ['keyboard', 'KBD-00001'],
    'by sku' => ['MSE-000', 'MSE-00002'],
]);

test('products can be sorted by the name of their default category', function () {
    $user = User::factory()->create();
    Product::factory()->create(['name' => 'Alpha', 'default_category_id' => Category::factory()->create(['name' => 'Monitors'])]);
    Product::factory()->create(['name' => 'Zeta', 'default_category_id' => Category::factory()->create(['name' => 'Accessories'])]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index', ['sort' => 'defaultCategory', 'direction' => 'asc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.name', 'Zeta')
        ->where('products.data.1.name', 'Alpha')
        ->where('filters.sort', 'defaultCategory')
    );
});

test('products can be sorted by their current price in the default currency and by their stock', function (string $column) {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();
    $cheaper = Product::factory()->create(['name' => 'Alpha']);
    $dearer = Product::factory()->create(['name' => 'Zeta']);
    ProductPrice::factory()->create(['product_id' => $cheaper->id, 'currency_id' => $currency->id, 'net' => 5000, 'gross' => 6150]);
    ProductPrice::factory()->create(['product_id' => $cheaper->id, 'currency_id' => $currency->id, 'net' => 1000, 'gross' => 1230]);
    ProductPrice::factory()->create(['product_id' => $dearer->id, 'currency_id' => $currency->id, 'net' => 2000, 'gross' => 2460]);
    ProductPrice::factory()->create(['product_id' => $dearer->id, 'currency_id' => Currency::factory(), 'net' => 1, 'gross' => 1]);
    ProductStock::factory()->create(['product_id' => $cheaper->id, 'quantity' => 2]);
    ProductStock::factory()->create(['product_id' => $dearer->id, 'quantity' => 1]);
    ProductStock::factory()->create(['product_id' => $dearer->id, 'quantity' => 4]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index', ['sort' => $column, 'direction' => 'desc']));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.id', $dearer->id)
        ->where('products.data.1.id', $cheaper->id)
    );
})->with(['netPrice', 'grossPrice', 'stock']);

test('the products listing gets the current price in each currency, the stock in each place and the default currency', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create(['code' => 'PLN']);
    $price = ProductPrice::factory()->create(['currency_id' => $currency->id, 'net' => 1000]);
    ProductPrice::factory()->create([
        'product_id' => $price->product_id,
        'currency_id' => $currency->id,
        'tax_id' => $price->tax_id,
        'net' => 1200,
    ]);
    $stock = ProductStock::factory()->create(['product_id' => $price->product_id, 'quantity' => 7]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('defaultCurrency.code', 'PLN')
        ->has('products.data.0.currentPrices', 1)
        ->where('products.data.0.currentPrices.0.currencyId', $currency->id)
        ->where('products.data.0.currentPrices.0.net', 1200)
        ->has('products.data.0.stocks', 1)
        ->where('products.data.0.stocks.0.placeId', $stock->place_id)
        ->where('products.data.0.stocks.0.quantity', 7)
    );
});

test('the products listing counts the units reserved in carts and in orders waiting for fulfilment', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();
    CartItem::factory()->create(['product_id' => $product->id, 'quantity' => 2]);
    Cart::withoutTouching(fn () => CartItem::factory()->for(Cart::factory()->expired())->create(['product_id' => $product->id, 'quantity' => 5]));
    OrderItem::factory()->for(Order::factory()->status(OrderStatus::Paid))->create(['product_id' => $product->id, 'quantity' => 3]);
    OrderItem::factory()->for(Order::factory()->fulfilled())->create(['product_id' => $product->id, 'quantity' => 5]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.products.index', ['search' => $product->sku]));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.reserved', ['inCarts' => 2, 'inOrders' => 3])
    );
});

test('products can be created with prices in several currencies, stored in grosze', function () {
    $user = User::factory()->create();
    $pln = Currency::factory()->default()->create(['code' => 'PLN']);
    $eur = Currency::factory()->create(['code' => 'EUR']);
    $tax = Tax::factory()->create(['rate' => 23]);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            'name' => 'Wireless keyboard',
            'sku' => ' kbd-00042 ',
            'slug' => '',
            'short_description' => 'Compact and quiet.',
            'description' => 'A longer description.',
            'is_promotion' => '1',
            'is_in_slider' => '1',
            'prices' => [
                $pln->id => ['currency_id' => $pln->id, 'tax_id' => $tax->id, 'net' => '10000', 'gross' => '12300'],
                $eur->id => ['currency_id' => $eur->id, 'tax_id' => $tax->id, 'net' => '2353', 'gross' => '2894'],
            ],
        ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    $product = Product::query()->sole();

    expect($product)
        ->sku->toBe('KBD-00042')
        ->slug->toBe('wireless-keyboard')
        ->is_promotion->toBeTrue()
        ->is_featured->toBeFalse()
        ->is_in_slider->toBeTrue();

    $this->assertDatabaseHas('product_prices', [
        'product_id' => $product->id,
        'currency_id' => $pln->id,
        'tax_id' => $tax->id,
        'tax_rate' => 23,
        'net' => 10000,
        'gross' => 12300,
    ]);
    $this->assertDatabaseHas('product_prices', [
        'product_id' => $product->id,
        'currency_id' => $eur->id,
        'net' => 2353,
        'gross' => 2894,
    ]);
});

test('a currency with empty price inputs gets no price', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();
    $tax = Tax::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [
                ['currency_id' => $currency->id, 'tax_id' => $tax->id, 'net' => '', 'gross' => ''],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('product_prices', 0);
});

test('a gross price typed by the user is accepted when the net price was calculated from it', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();
    $tax = Tax::factory()->create(['rate' => 23]);

    $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [
                ['currency_id' => $currency->id, 'tax_id' => $tax->id, 'net' => '813', 'gross' => '1000'],
            ],
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('product_prices', ['net' => 813, 'gross' => 1000]);
});

test('a gross price that does not match the net price and vat rate is rejected', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();
    $tax = Tax::factory()->create(['rate' => 23]);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [
                '7' => ['currency_id' => $currency->id, 'tax_id' => $tax->id, 'net' => '10000', 'gross' => '10800'],
            ],
        ]);

    $response->assertSessionHasErrors('prices.7.gross');
    $this->assertDatabaseCount('products', 0);
});

test('price amounts must be whole numbers of grosze', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();
    $tax = Tax::factory()->create(['rate' => 0]);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [
                ['currency_id' => $currency->id, 'tax_id' => $tax->id, 'net' => '12.50', 'gross' => '12.50'],
            ],
        ]);

    $response->assertSessionHasErrors(['prices.0.net', 'prices.0.gross']);
});

test('a filled price requires a currency, a vat rate and both amounts', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [
                ['currency_id' => '', 'tax_id' => '', 'net' => '1000', 'gross' => ''],
            ],
        ]);

    $response->assertSessionHasErrors(['prices.0.currency_id', 'prices.0.tax_id', 'prices.0.gross']);
});

test('prices cannot be set in an inactive currency', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->inactive()->create();
    $tax = Tax::factory()->create(['rate' => 0]);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [
                ['currency_id' => $currency->id, 'tax_id' => $tax->id, 'net' => '1000', 'gross' => '1000'],
            ],
        ]);

    $response->assertSessionHasErrors('prices.0.currency_id');
});

test('a product gets at most one new price per currency', function () {
    $user = User::factory()->create();
    $currency = Currency::factory()->default()->create();
    $tax = Tax::factory()->create(['rate' => 0]);
    $price = ['currency_id' => $currency->id, 'tax_id' => $tax->id, 'net' => '1000', 'gross' => '1000'];

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'prices' => [$price, $price],
        ]);

    $response->assertSessionHasErrors('prices.1.currency_id');
});

test('creating a product requires a name and a sku', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), []);

    $response->assertSessionHasErrors(['name', 'sku']);
});

test('product skus and slugs must be unique', function () {
    $user = User::factory()->create();
    Product::factory()->create(['sku' => 'KBD-00042', 'slug' => 'keyboard']);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            'name' => 'Keyboard',
            'sku' => 'kbd-00042',
            'slug' => 'keyboard',
        ]);

    $response->assertSessionHasErrors(['sku', 'slug']);
});

test('the sku and slug unique rules ignore the product itself when updating', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
        ]);

    $response->assertSessionHasNoErrors();
});

test('products can be updated', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['is_featured' => true, 'is_in_slider' => true]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => 'Updated name',
            'sku' => $product->sku,
            'slug' => 'updated-name',
            'short_description' => 'Updated short description.',
        ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    expect($product->fresh())
        ->name->toBe('Updated name')
        ->slug->toBe('updated-name')
        ->short_description->toBe('Updated short description.')
        ->is_featured->toBeFalse()
        ->is_in_slider->toBeFalse();
});

test('a changed price is pushed on top of the history of its currency and the old price is kept', function () {
    $user = User::factory()->create();
    $tax = Tax::factory()->create(['rate' => 23]);
    $oldPrice = ProductPrice::factory()->create(['tax_id' => $tax->id, 'net' => 10000, 'gross' => 12300]);
    $otherCurrency = Currency::factory()->create();
    $product = $oldPrice->product;

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'prices' => [
                ['currency_id' => $oldPrice->currency_id, 'tax_id' => $tax->id, 'net' => '20000', 'gross' => '24600'],
                ['currency_id' => $otherCurrency->id, 'tax_id' => $tax->id, 'net' => '5000', 'gross' => '6150'],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect($product->prices()->where('currency_id', $oldPrice->currency_id)->orderBy('id')->pluck('net')->all())
        ->toBe([10000, 20000])
        ->and($product->prices()->where('currency_id', $otherCurrency->id)->pluck('net')->all())
        ->toBe([5000]);
});

test('saving an unchanged price adds nothing to the history', function () {
    $user = User::factory()->create();
    $tax = Tax::factory()->create(['rate' => 23]);
    $price = ProductPrice::factory()->create(['tax_id' => $tax->id, 'net' => 10000, 'gross' => 12300]);
    $product = $price->product;

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'prices' => [
                ['currency_id' => $price->currency_id, 'tax_id' => $tax->id, 'net' => '10000', 'gross' => '12300'],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect($product->prices()->count())->toBe(1);
});

test('product images are stored on upload and deleted when removed', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'images' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.png')],
        ])
        ->assertSessionHasNoErrors();

    $product = Product::query()->sole();
    [$kept, $removed] = $product->images;
    Storage::disk('public')->assertExists([$kept, $removed]);

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'kept_images' => [$kept],
        ])
        ->assertSessionHasNoErrors();

    expect($product->fresh()->images)->toBe([$kept]);
    Storage::disk('public')->assertExists($kept);
    Storage::disk('public')->assertMissing($removed);
});

test('external image urls are used as they are and only stored images are deleted', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/photo.jpg', 'image');
    $user = User::factory()->create();
    $url = 'https://example.com/images/photo.jpg';
    $product = Product::factory()->create(['images' => [$url, 'products/photo.jpg']]);

    expect(array_column($product->imagesWithUrls(), 'url'))
        ->toBe([$url, Storage::disk('public')->url('products/photo.jpg')]);

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'kept_images' => ['products/photo.jpg'],
        ])
        ->assertSessionHasNoErrors();

    expect($product->fresh()->images)->toBe(['products/photo.jpg']);
    Storage::disk('public')->assertExists('products/photo.jpg');
});

test('kept images must belong to the product', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['images' => ['products/own.jpg']]);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'kept_images' => ['products/someone-elses.jpg'],
        ]);

    $response->assertSessionHasErrors('kept_images.0');
});

test('uploaded product images must be images', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ]);

    $response->assertSessionHasErrors('images.0');
});

test('the stock in each place is saved with the product and updated in place', function () {
    $user = User::factory()->create();
    $warsaw = Place::factory()->create();
    $cracow = Place::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'stocks' => [
                $warsaw->id => ['place_id' => $warsaw->id, 'quantity' => '12'],
                $cracow->id => ['place_id' => $cracow->id, 'quantity' => ''],
            ],
        ])
        ->assertSessionHasNoErrors();

    $product = Product::query()->sole();

    expect($product->stocks()->orderBy('place_id')->pluck('quantity', 'place_id')->all())
        ->toBe([$warsaw->id => 12, $cracow->id => 0]);

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'stocks' => [
                $warsaw->id => ['place_id' => $warsaw->id, 'quantity' => '5'],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect($product->stocks()->orderBy('place_id')->pluck('quantity', 'place_id')->all())
        ->toBe([$warsaw->id => 5, $cracow->id => 0]);
});

test('a stock quantity must be a whole number that is not negative', function (string $quantity) {
    $user = User::factory()->create();
    $place = Place::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'stocks' => [
                $place->id => ['place_id' => $place->id, 'quantity' => $quantity],
            ],
        ]);

    $response->assertSessionHasErrors("stocks.{$place->id}.quantity");
    $this->assertDatabaseCount('products', 0);
})->with([
    'negative' => ['-1'],
    'fraction' => ['1.5'],
]);

test('stock can only be kept once in each existing place', function () {
    $user = User::factory()->create();
    $place = Place::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            ...Product::factory()->raw(),
            'stocks' => [
                ['place_id' => $place->id, 'quantity' => '1'],
                ['place_id' => $place->id, 'quantity' => '2'],
                ['place_id' => $place->id + 1, 'quantity' => '3'],
            ],
        ]);

    $response->assertSessionHasErrors(['stocks.1.place_id', 'stocks.2.place_id']);
});

test('products can be deleted with their prices, stock and images', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/photo.jpg', 'image');
    $user = User::factory()->create();
    $price = ProductPrice::factory()->create();
    $product = $price->product;
    $stock = ProductStock::factory()->create(['product_id' => $product->id]);
    $product->update(['images' => ['products/photo.jpg']]);

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.products.destroy', $product));

    $response->assertRedirect();

    $this->assertModelMissing($product);
    $this->assertModelMissing($price);
    $this->assertModelMissing($stock);
    Storage::disk('public')->assertMissing('products/photo.jpg');
});

test('a product can be given a default category and have it cleared', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'default_category_id' => $category->id,
        ])
        ->assertSessionHasNoErrors();

    expect($product->fresh())->default_category_id->toBe($category->id);

    $this
        ->actingAs($user)
        ->patch(route('admin.products.update', $product), [
            'name' => $product->name,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'default_category_id' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($product->fresh())->default_category_id->toBeNull();
});

test('a product default category must exist', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.products.store'), [
            'name' => 'Wireless keyboard',
            'sku' => 'KBD-00042',
            'default_category_id' => 999,
        ]);

    $response->assertSessionHasErrors('default_category_id');
});
