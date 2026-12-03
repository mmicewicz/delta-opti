<?php

namespace App\Actions\Carriers;

use App\Models\Carrier;

class DeleteCarrier
{
    /**
     * Delete the given carrier.
     */
    public function handle(Carrier $carrier): void
    {
        $carrier->delete();
    }
}
