<?php

namespace App\Actions\Taxes;

use App\Models\Tax;

class DeleteTax
{
    /**
     * Delete the given tax.
     */
    public function handle(Tax $tax): void
    {
        $tax->delete();
    }
}
