<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PurchaseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\SelectPurchaseTypeRequest;
use Illuminate\Http\Response;

class PurchaseTypeController extends Controller
{
    /**
     * Remember whether the buyer shops as a private buyer (gross prices
     * first) or as a company (net prices first). The page switches the
     * prices itself, so nothing is sent back.
     */
    public function __invoke(SelectPurchaseTypeRequest $request): Response
    {
        $request->session()->put(PurchaseType::SESSION_KEY, $request->enum('type', PurchaseType::class)?->value);

        return response()->noContent();
    }
}
