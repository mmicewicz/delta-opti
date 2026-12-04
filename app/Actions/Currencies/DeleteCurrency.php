<?php

namespace App\Actions\Currencies;

use App\Enums\CacheTag;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;

class DeleteCurrency
{
    public function __construct(private SetDefaultCurrency $setDefaultCurrency) {}

    /**
     * Delete the given currency. When it was the default one, another
     * currency (an active one first) takes over that role. Everything
     * cached with currencies is flushed.
     */
    public function handle(Currency $currency): void
    {
        DB::transaction(function () use ($currency): void {
            $currency->delete();

            if (! $currency->is_default) {
                return;
            }

            $nextDefault = Currency::query()
                ->orderByDesc('is_active')
                ->orderBy('code')
                ->first();

            if ($nextDefault !== null) {
                $this->setDefaultCurrency->handle($nextDefault);
            }
        });

        CacheTag::Currencies->flush();
    }
}
