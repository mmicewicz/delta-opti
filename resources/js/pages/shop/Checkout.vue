<script setup lang="ts">
import { Head, router, useForm, useRemember } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, ShoppingBag } from '@lucide/vue';
import { computed, nextTick, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import ShopButton from '@/components/shop/atoms/ShopButton.vue';
import ShopCheckbox from '@/components/shop/atoms/ShopCheckbox.vue';
import ShopInput from '@/components/shop/atoms/ShopInput.vue';
import CartSummary from '@/components/shop/molecules/CartSummary.vue';
import CheckoutSteps from '@/components/shop/molecules/CheckoutSteps.vue';
import ChoiceOption from '@/components/shop/molecules/ChoiceOption.vue';
import FormSection from '@/components/shop/molecules/FormSection.vue';
import PaymentPending from '@/components/shop/molecules/PaymentPending.vue';
import SectionHeading from '@/components/shop/molecules/SectionHeading.vue';
import { useShopPreferences } from '@/composables/useShopPreferences';
import { rules, useValidator } from '@/composables/useValidator';
import type { ValidationRule } from '@/composables/useValidator';
import type { InputMask } from '@/lib/inputMasks';
import { phoneMask, postalCodeMask, taxNumberMask } from '@/lib/inputMasks';
import { show as cart } from '@/routes/cart';
import { store } from '@/routes/checkout';
import type {
    CheckoutForm,
    CheckoutOption,
    CheckoutStep,
    ShopCartItem,
} from '@/types';

type Props = {
    items: ShopCartItem[];
    carriers: CheckoutOption[];
    paymentMethods: CheckoutOption[];
};

const props = defineProps<Props>();

const PAYMENT_SIMULATION_MS = 2000;

type FormStep = Exclude<CheckoutStep, 'cart'>;
type Section = 'contact' | 'shipping' | 'billing';

type TextField = {
    [Key in keyof CheckoutForm]: CheckoutForm[Key] extends string ? Key : never;
}[keyof CheckoutForm];

type FieldConfig = {
    name: TextField;
    label: string;
    autocomplete: string;
    type?: 'text' | 'email' | 'tel';
    inputmode?: 'text' | 'email' | 'tel' | 'numeric';
    placeholder?: string;
    mask?: InputMask;
    wide?: boolean;
};

const form = useForm<CheckoutForm>('checkout', {
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    shipping_address: '',
    shipping_city: '',
    shipping_postal_code: '',
    shipping_country: 'Poland',
    billing_same_as_shipping: true,
    billing_is_company: false,
    billing_name: '',
    billing_company: '',
    billing_tax_number: '',
    billing_address: '',
    billing_city: '',
    billing_postal_code: '',
    billing_country: 'Poland',
    carrier_id: null,
    payment_method_id: null,
});

const progress = useRemember(
    reactive<{ step: FormStep }>({ step: 'details' }),
    'checkout-step',
) as { step: FormStep };
const step = computed(() => progress.step);

const openSections = reactive<Record<Section, boolean>>({
    contact: true,
    shipping: true,
    billing: false,
});

const contactFields: FieldConfig[] = [
    { name: 'first_name', label: 'First name', autocomplete: 'given-name' },
    { name: 'last_name', label: 'Last name', autocomplete: 'family-name' },
    {
        name: 'email',
        label: 'Email',
        autocomplete: 'email',
        type: 'email',
        inputmode: 'email',
    },
    {
        name: 'phone',
        label: 'Phone',
        autocomplete: 'tel',
        type: 'tel',
        inputmode: 'tel',
        placeholder: '123 456 789',
        mask: phoneMask,
    },
];

const shippingFields: FieldConfig[] = [
    {
        name: 'shipping_address',
        label: 'Street and number',
        autocomplete: 'shipping street-address',
        wide: true,
    },
    {
        name: 'shipping_postal_code',
        label: 'Postal code',
        autocomplete: 'shipping postal-code',
        inputmode: 'numeric',
        placeholder: '00-000',
        mask: postalCodeMask,
    },
    {
        name: 'shipping_city',
        label: 'City',
        autocomplete: 'shipping address-level2',
    },
    {
        name: 'shipping_country',
        label: 'Country',
        autocomplete: 'shipping country-name',
        wide: true,
    },
];

const companyFields: FieldConfig[] = [
    {
        name: 'billing_company',
        label: 'Company name',
        autocomplete: 'organization',
    },
    {
        name: 'billing_tax_number',
        label: 'Tax number (NIP)',
        autocomplete: 'off',
        inputmode: 'numeric',
        placeholder: '1234567890',
        mask: taxNumberMask,
    },
];

const billingAddressFields: FieldConfig[] = [
    {
        name: 'billing_name',
        label: 'Full name',
        autocomplete: 'billing name',
        wide: true,
    },
    {
        name: 'billing_address',
        label: 'Street and number',
        autocomplete: 'billing street-address',
        wide: true,
    },
    {
        name: 'billing_postal_code',
        label: 'Postal code',
        autocomplete: 'billing postal-code',
        inputmode: 'numeric',
        placeholder: '00-000',
        mask: postalCodeMask,
    },
    {
        name: 'billing_city',
        label: 'City',
        autocomplete: 'billing address-level2',
    },
    {
        name: 'billing_country',
        label: 'Country',
        autocomplete: 'billing country-name',
        wide: true,
    },
];

function inputProps({
    name: _name,
    wide: _wide,
    ...inputAttributes
}: FieldConfig): Omit<FieldConfig, 'name' | 'wide'> {
    return inputAttributes;
}

function requiredText(max = 255): ValidationRule[] {
    return [rules.required(), rules.maxLength(max)];
}

function whenSeparateInvoiceAddress(fieldRules: ValidationRule[]) {
    return (): ValidationRule[] =>
        form.billing_same_as_shipping ? [] : fieldRules;
}

function whenCompanyInvoice(fieldRules: ValidationRule[]) {
    return (): ValidationRule[] => (form.billing_is_company ? fieldRules : []);
}

const validator = useValidator(form, {
    first_name: requiredText(),
    last_name: requiredText(),
    email: [...requiredText(), rules.email()],
    phone: [rules.required(), rules.phone()],
    shipping_address: requiredText(),
    shipping_city: requiredText(),
    shipping_postal_code: [rules.required(), rules.postalCode()],
    shipping_country: requiredText(),
    billing_company: whenCompanyInvoice(requiredText()),
    billing_tax_number: whenCompanyInvoice([
        rules.required(),
        rules.taxNumber(),
    ]),
    billing_name: whenSeparateInvoiceAddress(requiredText()),
    billing_address: whenSeparateInvoiceAddress(requiredText()),
    billing_city: whenSeparateInvoiceAddress(requiredText()),
    billing_postal_code: whenSeparateInvoiceAddress([
        rules.required(),
        rules.postalCode(),
    ]),
    billing_country: whenSeparateInvoiceAddress(requiredText()),
    carrier_id: [rules.required('Choose how to deliver the order.')],
    payment_method_id: [rules.required('Choose how to pay for the order.')],
});

const sectionFields: Record<Section, (keyof CheckoutForm)[]> = {
    contact: contactFields.map((field) => field.name),
    shipping: shippingFields.map((field) => field.name),
    billing: [...companyFields, ...billingAddressFields].map(
        (field) => field.name,
    ),
};

function sectionHasErrors(section: Section): boolean {
    return sectionFields[section].some((field) => validator.errors[field]);
}

const selectedCarrier = computed(() =>
    props.carriers.find((carrier) => carrier.id === form.carrier_id),
);

const selectedPaymentMethod = computed(() =>
    props.paymentMethods.find(
        (paymentMethod) => paymentMethod.id === form.payment_method_id,
    ),
);

const isPaying = ref(false);
const preferences = useShopPreferences();
const hasUnavailableItems = computed(() =>
    props.items.some((item) => preferences.priceOf(item.prices) === null),
);

function goTo(next: FormStep): void {
    progress.step = next;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function continueFromDetails(): Promise<void> {
    const sections = Object.keys(sectionFields) as Section[];

    if (validator.validate(sections.flatMap((key) => sectionFields[key]))) {
        goTo('delivery');

        return;
    }

    sections
        .filter(sectionHasErrors)
        .forEach((section) => (openSections[section] = true));

    await nextTick();

    const firstInvalid = sections
        .flatMap((key) => sectionFields[key])
        .find((field) => validator.errors[field]);

    if (firstInvalid) {
        document.getElementById(firstInvalid)?.focus();
    }
}

function continueFromDelivery(): void {
    if (validator.validate(['carrier_id'])) {
        goTo('payment');
    }
}

async function placeOrder(): Promise<void> {
    if (!validator.validate(['payment_method_id'])) {
        return;
    }

    isPaying.value = true;
    await new Promise((resolve) => setTimeout(resolve, PAYMENT_SIMULATION_MS));

    form.transform((data) => {
        const sameAddress = data.billing_same_as_shipping;

        return {
            ...data,
            billing_name: sameAddress
                ? `${data.first_name} ${data.last_name}`
                : data.billing_name,
            billing_company: data.billing_is_company
                ? data.billing_company
                : null,
            billing_tax_number: data.billing_is_company
                ? data.billing_tax_number
                : null,
            billing_address: sameAddress
                ? data.shipping_address
                : data.billing_address,
            billing_city: sameAddress ? data.shipping_city : data.billing_city,
            billing_postal_code: sameAddress
                ? data.shipping_postal_code
                : data.billing_postal_code,
            billing_country: sameAddress
                ? data.shipping_country
                : data.billing_country,
        };
    }).post(store.url(), {
        onFinish: () => {
            isPaying.value = false;
        },
        onSuccess: () => {
            form.reset();
            validator.reset();
            progress.step = 'details';
        },
        onError: (errors) => {
            if (errors.cart) {
                toast.error(errors.cart);
                router.visit(cart.url());

                return;
            }

            toast.error('The order could not be placed. Check your details.');
            goTo('details');
        },
    });
}
</script>

<template>
    <Head title="Checkout" />

    <PaymentPending
        v-if="isPaying"
        :payment-method="selectedPaymentMethod?.name"
    />

    <div class="mx-auto w-[90%] max-w-7xl space-y-10">
        <CheckoutSteps :current="step" />

        <div class="grid items-start gap-8 lg:grid-cols-[1fr_24rem]">
            <form novalidate class="flex flex-col gap-6" @submit.prevent>
                <template v-if="step === 'details'">
                    <SectionHeading
                        eyebrow="Checkout"
                        title="Your details"
                        description="Where to send the order and whom to make the invoice out to."
                    />

                    <FormSection
                        v-model:open="openSections.contact"
                        title="Contact details"
                        description="We will send the order confirmation here."
                        :invalid="sectionHasErrors('contact')"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <ShopInput
                                v-for="field in contactFields"
                                :id="field.name"
                                :key="field.name"
                                v-model="form[field.name]"
                                v-bind="inputProps(field)"
                                :class="{ 'sm:col-span-2': field.wide }"
                                :error="validator.errors[field.name]"
                                required
                                @blur="validator.touch(field.name)"
                            />
                        </div>
                    </FormSection>

                    <FormSection
                        v-model:open="openSections.shipping"
                        title="Shipping address"
                        :invalid="sectionHasErrors('shipping')"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <ShopInput
                                v-for="field in shippingFields"
                                :id="field.name"
                                :key="field.name"
                                v-model="form[field.name]"
                                v-bind="inputProps(field)"
                                :class="{ 'sm:col-span-2': field.wide }"
                                :error="validator.errors[field.name]"
                                required
                                @blur="validator.touch(field.name)"
                            />
                        </div>
                    </FormSection>

                    <FormSection
                        v-model:open="openSections.billing"
                        title="Invoice details"
                        description="By default the invoice is made out to you, at the shipping address."
                        :invalid="sectionHasErrors('billing')"
                    >
                        <div class="flex flex-col gap-6">
                            <div class="flex flex-col gap-4">
                                <ShopCheckbox
                                    id="billing_is_company"
                                    v-model="form.billing_is_company"
                                    label="Make the invoice out to a company"
                                />
                                <div
                                    v-if="form.billing_is_company"
                                    class="grid gap-4 sm:grid-cols-2"
                                >
                                    <ShopInput
                                        v-for="field in companyFields"
                                        :id="field.name"
                                        :key="field.name"
                                        v-model="form[field.name]"
                                        v-bind="inputProps(field)"
                                        :error="validator.errors[field.name]"
                                        required
                                        @blur="validator.touch(field.name)"
                                    />
                                </div>
                            </div>

                            <div class="flex flex-col gap-4">
                                <ShopCheckbox
                                    id="billing_same_as_shipping"
                                    v-model="form.billing_same_as_shipping"
                                    label="Use my name and the shipping address on the invoice"
                                />
                                <div
                                    v-if="!form.billing_same_as_shipping"
                                    class="grid gap-4 sm:grid-cols-2"
                                >
                                    <ShopInput
                                        v-for="field in billingAddressFields"
                                        :id="field.name"
                                        :key="field.name"
                                        v-model="form[field.name]"
                                        v-bind="inputProps(field)"
                                        :class="{
                                            'sm:col-span-2': field.wide,
                                        }"
                                        :error="validator.errors[field.name]"
                                        required
                                        @blur="validator.touch(field.name)"
                                    />
                                </div>
                            </div>
                        </div>
                    </FormSection>

                    <div class="flex flex-wrap justify-between gap-3">
                        <ShopButton :href="cart.url()" variant="outline">
                            <ArrowLeft class="size-4" />
                            Back to the cart
                        </ShopButton>
                        <ShopButton size="lg" @click="continueFromDetails">
                            Continue
                            <ArrowRight class="size-4" />
                        </ShopButton>
                    </div>
                </template>

                <template v-else-if="step === 'delivery'">
                    <SectionHeading
                        eyebrow="Checkout"
                        title="Delivery"
                        description="Choose who brings the order to you."
                    />

                    <fieldset class="flex flex-col gap-3">
                        <legend class="sr-only">Carrier</legend>
                        <ChoiceOption
                            v-for="carrier in carriers"
                            :key="carrier.id"
                            v-model="form.carrier_id"
                            name="carrier_id"
                            :option="carrier"
                        />
                        <p
                            v-if="carriers.length === 0"
                            class="text-sm text-slate-500"
                        >
                            No carrier is available right now.
                        </p>
                        <p
                            v-if="validator.errors.carrier_id"
                            class="text-sm text-red-600"
                        >
                            {{ validator.errors.carrier_id }}
                        </p>
                    </fieldset>

                    <div class="flex flex-wrap justify-between gap-3">
                        <ShopButton variant="outline" @click="goTo('details')">
                            <ArrowLeft class="size-4" />
                            Back
                        </ShopButton>
                        <ShopButton size="lg" @click="continueFromDelivery">
                            Continue
                            <ArrowRight class="size-4" />
                        </ShopButton>
                    </div>
                </template>

                <template v-else>
                    <SectionHeading
                        eyebrow="Checkout"
                        title="Payment"
                        description="Choose how to pay for the order."
                    />

                    <fieldset class="flex flex-col gap-3">
                        <legend class="sr-only">Payment method</legend>
                        <ChoiceOption
                            v-for="paymentMethod in paymentMethods"
                            :key="paymentMethod.id"
                            v-model="form.payment_method_id"
                            name="payment_method_id"
                            :option="paymentMethod"
                        />
                        <p
                            v-if="paymentMethods.length === 0"
                            class="text-sm text-slate-500"
                        >
                            No payment method is available right now.
                        </p>
                        <p
                            v-if="validator.errors.payment_method_id"
                            class="text-sm text-red-600"
                        >
                            {{ validator.errors.payment_method_id }}
                        </p>
                    </fieldset>

                    <dl
                        class="grid gap-4 rounded-3xl bg-white p-6 text-sm ring-1 ring-slate-200 sm:grid-cols-2"
                    >
                        <div>
                            <dt class="font-semibold text-slate-500">
                                Delivery to
                            </dt>
                            <dd class="mt-1 text-slate-950">
                                {{ form.first_name }} {{ form.last_name }}<br />
                                {{ form.shipping_address }}<br />
                                {{ form.shipping_postal_code }}
                                {{ form.shipping_city }},
                                {{ form.shipping_country }}
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-500">
                                Carrier
                            </dt>
                            <dd class="mt-1 text-slate-950">
                                {{ selectedCarrier?.name }}
                            </dd>
                        </div>
                    </dl>

                    <div class="flex flex-wrap justify-between gap-3">
                        <ShopButton
                            variant="outline"
                            :disabled="isPaying || form.processing"
                            @click="goTo('delivery')"
                        >
                            <ArrowLeft class="size-4" />
                            Back
                        </ShopButton>
                        <ShopButton
                            variant="accent"
                            size="lg"
                            :disabled="
                                isPaying ||
                                form.processing ||
                                hasUnavailableItems
                            "
                            @click="placeOrder"
                        >
                            <ShoppingBag class="size-4" />
                            {{
                                isPaying
                                    ? 'Paying…'
                                    : form.processing
                                      ? 'Placing the order…'
                                      : 'Place order and pay'
                            }}
                        </ShopButton>
                    </div>
                </template>
            </form>

            <CartSummary
                :items="items"
                show-items
                class="lg:sticky lg:top-28"
            />
        </div>
    </div>
</template>
