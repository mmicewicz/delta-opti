<?php

namespace App\Actions\Carriers;

use App\Data\CarrierData;
use App\Enums\CacheTag;
use App\Models\Carrier;

class CreateCarrier
{
    /**
     * Create a new carrier and flush the cached carriers.
     */
    public function handle(CarrierData $data): Carrier
    {
        $carrier = Carrier::create([
            'name' => $data->name,
            'logo_url' => $data->logoUrl,
            'is_active' => $data->isActive,
        ]);

        CacheTag::Carriers->flush();

        return $carrier;
    }
}
