<?php

use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CartItemController;
use App\Http\Controllers\Shop\CategoryController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\CurrencyController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\PurchaseTypeController;
use App\Http\Controllers\Shop\SearchController;
use App\Http\Middleware\ShareShopData;
use Illuminate\Support\Facades\Route;

Route::middleware(ShareShopData::class)->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('search', SearchController::class)->name('search');
    Route::get('categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('categories/{category:slug}/{product:slug}', [ProductController::class, 'show'])
        ->withoutScopedBindings()
        ->name('products.show');
    Route::post('currency', CurrencyController::class)->name('currency.update');
    Route::post('purchase-type', PurchaseTypeController::class)->name('purchase-type.update');
    Route::get('cart', [CartController::class, 'show'])->name('cart.show');
    Route::middleware('throttle:cart')->group(function () {
        Route::post('cart/items', [CartItemController::class, 'store'])->name('cart.items.store');
        Route::patch('cart/items/{product}', [CartItemController::class, 'update'])->name('cart.items.update');
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    });
    Route::delete('cart/items/{product}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');
    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::get('checkout/thank-you', [CheckoutController::class, 'thankYou'])->name('checkout.thank-you');
});

require __DIR__.'/admin.php';
