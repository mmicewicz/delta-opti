<?php

namespace App\Actions\Taxes;

use App\Data\TaxData;
use App\Models\Tax;

class UpdateTax
{
    /**
     * Update the given tax.
     */
    public function handle(Tax $tax, TaxData $data): Tax
    {
        $tax->update([
            'name' => $data->name,
            'rate' => $data->rate,
        ]);

        return $tax;
    }
}
