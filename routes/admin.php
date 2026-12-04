<?php

use App\Http\Controllers\CarrierController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExchangeRateController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPriceController;
use App\Http\Controllers\TaxController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->middleware(['auth', 'verified'])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::name('admin.')->group(function () {
            Route::get('currencies', [CurrencyController::class, 'index'])->name('currencies.index');
            Route::post('currencies', [CurrencyController::class, 'store'])->name('currencies.store');
            Route::patch('currencies/{currency}', [CurrencyController::class, 'update'])->name('currencies.update');
            Route::delete('currencies/{currency}', [CurrencyController::class, 'destroy'])->name('currencies.destroy');

            Route::get('taxes', [TaxController::class, 'index'])->name('taxes.index');
            Route::post('taxes', [TaxController::class, 'store'])->name('taxes.store');
            Route::patch('taxes/{tax}', [TaxController::class, 'update'])->name('taxes.update');
            Route::delete('taxes/{tax}', [TaxController::class, 'destroy'])->name('taxes.destroy');

            Route::get('places', [PlaceController::class, 'index'])->name('places.index');
            Route::post('places', [PlaceController::class, 'store'])->name('places.store');
            Route::patch('places/{place}', [PlaceController::class, 'update'])->name('places.update');
            Route::delete('places/{place}', [PlaceController::class, 'destroy'])->name('places.destroy');

            Route::get('payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
            Route::post('payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
            Route::patch('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
            Route::delete('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

            Route::get('carriers', [CarrierController::class, 'index'])->name('carriers.index');
            Route::post('carriers', [CarrierController::class, 'store'])->name('carriers.store');
            Route::patch('carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
            Route::delete('carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

            Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::post('products', [ProductController::class, 'store'])->name('products.store');
            Route::patch('products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
            Route::get('products/{product}/currencies/{currency}/prices', [ProductPriceController::class, 'index'])->name('products.prices.index');

            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/fulfilment', [OrderController::class, 'fulfilment'])->name('orders.fulfilment.show');
            Route::post('orders/{order}/fulfilment', [OrderController::class, 'fulfil'])->name('orders.fulfilment.store');
            Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status.update');
            Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

            Route::get('carts', [CartController::class, 'index'])->name('carts.index');
            Route::get('carts/{cart}', [CartController::class, 'show'])->name('carts.show');
            Route::delete('carts/{cart}', [CartController::class, 'destroy'])->name('carts.destroy');

            Route::get('exchange-rates', ExchangeRateController::class)->name('exchange-rates.index');
        });
    });

// Settings routes (routes/settings.php) keep their own route names, only
// their URL path moves under /admin.
Route::prefix('admin')->group(function () {
    require __DIR__.'/settings.php';
});
