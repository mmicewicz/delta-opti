<?php

namespace App\Actions\Carriers;

use App\Data\CarrierData;
use App\Models\Carrier;

class CreateCarrier
{
    /**
     * Create a new carrier.
     */
    public function handle(CarrierData $data): Carrier
    {
        return Carrier::create([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);
    }
}
