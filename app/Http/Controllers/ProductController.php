<?php

namespace App\Http\Controllers;

use App\Actions\Products\CreateProduct;
use App\Actions\Products\DeleteProduct;
use App\Actions\Products\UpdateProduct;
use App\Http\Requests\Products\SaveProductRequest;
use App\Models\Product;
use App\Queries\Currencies\ListActiveCurrencies;
use App\Queries\Places\ListPlaces;
use App\Queries\ProductPrices\ListCurrentProductPrices;
use App\Queries\Products\ListProducts;
use App\Queries\ProductStocks\ListProductStocks;
use App\Queries\Taxes\ListTaxes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of the products.
     */
    public function index(
        Request $request,
        ListProducts $listProducts,
        ListCurrentProductPrices $listCurrentProductPrices,
        ListProductStocks $listProductStocks,
        ListPlaces $listPlaces,
        ListTaxes $listTaxes,
        ListActiveCurrencies $listActiveCurrencies,
    ): Response {
        $search = $request->string('search')->trim()->toString();

        $products = $listProducts->handle($search !== '' ? $search : null);

        /** @var list<int> $productIds */
        $productIds = array_column($products->items(), 'id');
        $currentPrices = $listCurrentProductPrices->handle($productIds);
        $stocks = $listProductStocks->handle($productIds);

        $products->through(fn (array $product): array => [
            ...$product,
            'currentPrices' => $currentPrices->get($product['id'], []),
            'stocks' => $stocks->get($product['id'], []),
        ]);

        return Inertia::render('admin/products/Index', [
            'products' => $products,
            'filters' => ['search' => $search],
            'places' => $listPlaces->handle(),
            'taxes' => $listTaxes->handle(),
            'currencies' => $listActiveCurrencies->handle(),
        ]);
    }

    /**
     * Store a newly created product.
     */
    public function store(SaveProductRequest $request, CreateProduct $createProduct): RedirectResponse
    {
        $createProduct->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product created.')]);

        return back();
    }

    /**
     * Update the specified product.
     */
    public function update(SaveProductRequest $request, Product $product, UpdateProduct $updateProduct): RedirectResponse
    {
        $updateProduct->handle($product, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product updated.')]);

        return back();
    }

    /**
     * Remove the specified product.
     */
    public function destroy(Product $product, DeleteProduct $deleteProduct): RedirectResponse
    {
        $deleteProduct->handle($product);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product deleted.')]);

        return back();
    }
}
