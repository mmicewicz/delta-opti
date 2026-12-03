<?php

namespace App\Actions\Taxes;

use App\Data\TaxData;
use App\Models\Tax;

class CreateTax
{
    /**
     * Create a new tax.
     */
    public function handle(TaxData $data): Tax
    {
        return Tax::create([
            'name' => $data->name,
            'rate' => $data->rate,
        ]);
    }
}
