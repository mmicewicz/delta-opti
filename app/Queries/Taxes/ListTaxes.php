<?php

namespace App\Queries\Taxes;

use App\Models\Tax;
use Illuminate\Database\Eloquent\Collection;

class ListTaxes
{
    /**
     * Get all taxes ordered by rate, for the admin listing.
     *
     * @return Collection<int, Tax>
     */
    public function handle(): Collection
    {
        return Tax::query()
            ->orderBy('rate')
            ->get(['id', 'name', 'rate']);
    }
}
