<?php

namespace App\Actions\Carriers;

use App\Data\CarrierData;
use App\Enums\CacheTag;
use App\Models\Carrier;

class UpdateCarrier
{
    /**
     * Update the given carrier and flush the cached carriers.
     */
    public function handle(Carrier $carrier, CarrierData $data): Carrier
    {
        $carrier->update([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);

        CacheTag::Carriers->flush();

        return $carrier;
    }
}
