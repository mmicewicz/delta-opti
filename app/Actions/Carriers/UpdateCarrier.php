<?php

namespace App\Actions\Carriers;

use App\Data\CarrierData;
use App\Models\Carrier;

class UpdateCarrier
{
    /**
     * Update the given carrier.
     */
    public function handle(Carrier $carrier, CarrierData $data): Carrier
    {
        $carrier->update([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);

        return $carrier;
    }
}
