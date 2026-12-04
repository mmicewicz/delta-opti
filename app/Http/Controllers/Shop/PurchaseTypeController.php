<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PurchaseType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\SelectPurchaseTypeRequest;
use Illuminate\Http\RedirectResponse;

class PurchaseTypeController extends Controller
{
    /**
     * Switch between shopping as a private buyer (gross prices first) and
     * as a company (net prices first).
     */
    public function __invoke(SelectPurchaseTypeRequest $request): RedirectResponse
    {
        $request->session()->put(PurchaseType::SESSION_KEY, $request->enum('type', PurchaseType::class)?->value);

        return back();
    }
}
