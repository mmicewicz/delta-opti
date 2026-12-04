<?php

namespace App\Http\Controllers\Shop;

use App\Actions\PurchaseTypes\SelectPurchaseType;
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
    public function __invoke(SelectPurchaseTypeRequest $request, SelectPurchaseType $selectPurchaseType): Response
    {
        $selectPurchaseType->handle($request->session(), $request->purchaseType());

        return response()->noContent();
    }
}
