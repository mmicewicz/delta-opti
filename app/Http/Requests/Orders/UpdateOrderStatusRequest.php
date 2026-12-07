<?php

namespace App\Http\Requests\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. Only the statuses
     * a worker may set by hand at this point of the order are accepted, so
     * an order cannot be marked fulfilled or delivered without its stock
     * being sent.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');

        return [
            'status' => ['required', Rule::enum(OrderStatus::class)->only(OrderStatus::settableByHand($order->status, $order->fulfilled_at !== null))],
        ];
    }

    /**
     * Get the validated status.
     */
    public function status(): OrderStatus
    {
        return $this->enum('status', OrderStatus::class);
    }
}
