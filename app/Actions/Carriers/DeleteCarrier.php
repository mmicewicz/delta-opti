<?php

namespace App\Actions\Carriers;

use App\Enums\CacheTag;
use App\Models\Carrier;

class DeleteCarrier
{
    /**
     * Delete the given carrier and flush the cached carriers.
     */
    public function handle(Carrier $carrier): void
    {
        $carrier->delete();

        CacheTag::Carriers->flush();
    }
}
