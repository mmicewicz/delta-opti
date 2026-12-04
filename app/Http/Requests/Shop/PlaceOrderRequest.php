<?php

namespace App\Http\Requests\Shop;

use App\Data\OrderBuyerData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The checkout
     * fills the invoice fields from the buyer's name and the shipping
     * address when the buyer wants the invoice there, so they are always
     * required; the company and its tax number only for a company invoice.
     * The carrier and the payment method must be active.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'shipping_city' => ['required', 'string', 'max:255'],
            'shipping_postal_code' => ['required', 'string', 'max:16'],
            'shipping_country' => ['required', 'string', 'max:255'],
            'billing_is_company' => ['boolean'],
            'billing_name' => ['required', 'string', 'max:255'],
            'billing_company' => ['nullable', 'required_if_accepted:billing_is_company', 'string', 'max:255'],
            'billing_tax_number' => ['nullable', 'required_if_accepted:billing_is_company', 'string', 'max:32'],
            'billing_address' => ['required', 'string', 'max:255'],
            'billing_city' => ['required', 'string', 'max:255'],
            'billing_postal_code' => ['required', 'string', 'max:16'],
            'billing_country' => ['required', 'string', 'max:255'],
            'carrier_id' => ['required', 'integer', Rule::exists('carriers', 'id')->where('is_active', true)],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)],
        ];
    }

    /**
     * Build the buyer data from the validated input.
     */
    public function toData(): OrderBuyerData
    {
        $isCompany = $this->boolean('billing_is_company');

        return new OrderBuyerData(
            firstName: $this->string('first_name')->toString(),
            lastName: $this->string('last_name')->toString(),
            email: $this->string('email')->toString(),
            phone: $this->string('phone')->toString(),
            shippingAddress: $this->string('shipping_address')->toString(),
            shippingCity: $this->string('shipping_city')->toString(),
            shippingPostalCode: $this->string('shipping_postal_code')->toString(),
            shippingCountry: $this->string('shipping_country')->toString(),
            billingName: $this->string('billing_name')->toString(),
            billingCompany: $isCompany ? $this->string('billing_company')->toString() : null,
            billingTaxNumber: $isCompany ? $this->string('billing_tax_number')->toString() : null,
            billingAddress: $this->string('billing_address')->toString(),
            billingCity: $this->string('billing_city')->toString(),
            billingPostalCode: $this->string('billing_postal_code')->toString(),
            billingCountry: $this->string('billing_country')->toString(),
            carrierId: $this->integer('carrier_id'),
            paymentMethodId: $this->integer('payment_method_id'),
        );
    }
}
