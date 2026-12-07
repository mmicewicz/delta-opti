<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/admin/places';
import type { Place } from '@/types';

type Props = {
    open: boolean;
    place: Place | null;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formKey = ref(0);

const isEditing = computed(() => props.place !== null);

const handleOpenChange = (nextOpen: boolean) => {
    emit('update:open', nextOpen);
};

watch(
    () => props.open,
    (open) => {
        if (open) {
            formKey.value++;
        }
    },
);
</script>

<template>
    <Dialog :open="props.open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-xl">
            <Form
                :key="formKey"
                v-bind="isEditing ? update.form(props.place!.id) : store.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
                @success="handleOpenChange(false)"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Edit place' : 'Add place' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? 'Update the location contact details.'
                                : 'Add a new location to the application.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="name">Name</Label>
                    <Input
                        id="name"
                        name="name"
                        data-test="place-name-input"
                        placeholder="Magazyn Warszawa"
                        :default-value="props.place?.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="address">Address</Label>
                    <Input
                        id="address"
                        name="address"
                        data-test="place-address-input"
                        placeholder="ul. Marszałkowska 100"
                        :default-value="props.place?.address"
                        required
                    />
                    <InputError :message="errors.address" />
                </div>

                <div class="grid gap-4 sm:grid-cols-[10rem_1fr]">
                    <div class="grid gap-2">
                        <Label for="postal_code">Postal code</Label>
                        <Input
                            id="postal_code"
                            name="postal_code"
                            data-test="place-postal-code-input"
                            placeholder="00-026"
                            :default-value="props.place?.postalCode"
                            required
                        />
                        <InputError :message="errors.postal_code" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="city">City</Label>
                        <Input
                            id="city"
                            name="city"
                            data-test="place-city-input"
                            placeholder="Warszawa"
                            :default-value="props.place?.city"
                            required
                        />
                        <InputError :message="errors.city" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="country">Country</Label>
                    <Input
                        id="country"
                        name="country"
                        data-test="place-country-input"
                        placeholder="Polska"
                        :default-value="props.place?.country ?? 'Polska'"
                        required
                    />
                    <InputError :message="errors.country" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="phone">Phone</Label>
                        <Input
                            id="phone"
                            name="phone"
                            type="tel"
                            data-test="place-phone-input"
                            placeholder="+48 22 123 45 67"
                            :default-value="props.place?.phone ?? undefined"
                        />
                        <InputError :message="errors.phone" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            name="email"
                            type="email"
                            data-test="place-email-input"
                            placeholder="magazyn@example.com"
                            :default-value="props.place?.email ?? undefined"
                        />
                        <InputError :message="errors.email" />
                    </div>
                </div>

                <div class="grid gap-1">
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="is_default"
                            name="is_default"
                            data-test="place-is-default-input"
                            :default-value="props.place?.isDefault ?? false"
                        />
                        <Label for="is_default">Default place</Label>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Orders take their units from the default place first.
                        Without it, from the place holding the most units. Only
                        one place can be the default one.
                    </p>
                    <InputError :message="errors.is_default" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary"> Cancel </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        data-test="place-submit"
                        :disabled="processing"
                    >
                        {{ isEditing ? 'Save' : 'Add place' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
