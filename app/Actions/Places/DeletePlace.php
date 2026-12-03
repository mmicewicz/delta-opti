<?php

namespace App\Actions\Places;

use App\Models\Place;

class DeletePlace
{
    /**
     * Delete the given place.
     */
    public function handle(Place $place): void
    {
        $place->delete();
    }
}
