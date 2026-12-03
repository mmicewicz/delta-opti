<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Place, ProductStock } from '@/types';

type Props = {
    places: Place[];
    stocks: ProductStock[];
    errors: Record<string, string>;
};

const props = defineProps<Props>();

const quantityIn = (place: Place): number =>
    props.stocks.find((stock) => stock.placeId === place.id)?.quantity ?? 0;

const fieldError = (place: Place, field: 'place_id' | 'quantity') =>
    props.errors[`stocks.${place.id}.${field}`];
</script>

<template>
    <div class="min-w-0 space-y-4" data-test="product-stocks">
        <p v-if="!places.length" class="text-sm text-muted-foreground">
            Add a place first to keep stock in it.
        </p>

        <div v-else class="divide-y rounded-lg border">
            <div
                v-for="place in places"
                :key="place.id"
                class="grid min-w-0 gap-2 px-4 py-3 sm:grid-cols-[1fr_10rem] sm:items-center sm:gap-4"
            >
                <input
                    type="hidden"
                    :name="`stocks[${place.id}][place_id]`"
                    :value="place.id"
                />

                <Label
                    :for="`stock-${place.id}`"
                    class="min-w-0 flex-col items-start gap-0.5"
                >
                    <span class="font-medium">{{ place.name }}</span>
                    <span
                        class="text-sm font-normal break-words text-muted-foreground"
                    >
                        {{ place.city }}, {{ place.address }}
                    </span>
                </Label>

                <div class="grid gap-1">
                    <Input
                        :id="`stock-${place.id}`"
                        type="number"
                        :name="`stocks[${place.id}][quantity]`"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        placeholder="0"
                        class="text-right tabular-nums"
                        :data-test="`product-stock-${place.id}`"
                        :default-value="quantityIn(place)"
                    />
                    <InputError :message="fieldError(place, 'quantity')" />
                    <InputError :message="fieldError(place, 'place_id')" />
                </div>
            </div>
        </div>

        <p class="text-xs text-muted-foreground">
            Pieces available in each place. An empty field means 0.
        </p>
    </div>
</template>
