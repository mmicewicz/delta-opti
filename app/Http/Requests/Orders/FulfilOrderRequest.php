<?php

namespace App\Http\Requests\Orders;

use App\Data\OrderShipmentData;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FulfilOrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request: the units of
     * each ordered product to send from each place. Whether a place still
     * holds them is checked by FulfilOrder, under a lock on the products.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'shipments' => ['required', 'array', 'min:1'],
            'shipments.*.order_item_id' => ['required', 'integer', Rule::exists('order_items', 'id')->where('order_id', $this->order()->id)],
            'shipments.*.place_id' => ['required', 'integer', Rule::exists('places', 'id')],
            'shipments.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Get the checks that run after the rules: a place is given once per
     * product, and every product that still exists is sent in full, no
     * more and no fewer units than were ordered.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $shipments = collect($this->toData());

                if ($shipments->duplicates(fn (OrderShipmentData $shipment): string => "{$shipment->orderItemId}-{$shipment->placeId}")->isNotEmpty()) {
                    $validator->errors()->add('shipments', __('Give each place once per product.'));

                    return;
                }

                $this->order()->items()->whereNotNull('product_id')->get()->each(function (OrderItem $item) use ($shipments, $validator): void {
                    $sent = $shipments->where('orderItemId', $item->id)->sum('quantity');

                    if ($sent !== $item->quantity) {
                        $validator->errors()->add('shipments', __('Send exactly :count units of :name.', ['count' => $item->quantity, 'name' => $item->product_name]));
                    }
                });
            },
        ];
    }

    /**
     * Build the shipments from the validated input.
     *
     * @return list<OrderShipmentData>
     */
    public function toData(): array
    {
        /** @var list<array{order_item_id: int|string, place_id: int|string, quantity: int|string}> $shipments */
        $shipments = $this->input('shipments', []);

        return array_map(fn (array $shipment): OrderShipmentData => new OrderShipmentData(
            orderItemId: (int) $shipment['order_item_id'],
            placeId: (int) $shipment['place_id'],
            quantity: (int) $shipment['quantity'],
        ), $shipments);
    }

    /**
     * Get the order being fulfilled.
     */
    private function order(): Order
    {
        /** @var Order $order */
        $order = $this->route('order');

        return $order;
    }
}
