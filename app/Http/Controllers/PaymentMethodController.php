<?php

namespace App\Http\Controllers;

use App\Actions\PaymentMethods\CreatePaymentMethod;
use App\Actions\PaymentMethods\DeletePaymentMethod;
use App\Actions\PaymentMethods\UpdatePaymentMethod;
use App\Http\Requests\PaymentMethods\SavePaymentMethodRequest;
use App\Models\PaymentMethod;
use App\Queries\PaymentMethods\ListPaymentMethods;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller
{
    /**
     * Display a listing of the payment methods.
     */
    public function index(ListPaymentMethods $listPaymentMethods): Response
    {
        return Inertia::render('admin/payment-methods/Index', [
            'paymentMethods' => $listPaymentMethods->handle(),
        ]);
    }

    /**
     * Store a newly created payment method.
     */
    public function store(SavePaymentMethodRequest $request, CreatePaymentMethod $createPaymentMethod): RedirectResponse
    {
        $createPaymentMethod->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment method created.')]);

        return back();
    }

    /**
     * Update the specified payment method.
     */
    public function update(SavePaymentMethodRequest $request, PaymentMethod $paymentMethod, UpdatePaymentMethod $updatePaymentMethod): RedirectResponse
    {
        $updatePaymentMethod->handle($paymentMethod, $request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment method updated.')]);

        return back();
    }

    /**
     * Remove the specified payment method.
     */
    public function destroy(PaymentMethod $paymentMethod, DeletePaymentMethod $deletePaymentMethod): RedirectResponse
    {
        $deletePaymentMethod->handle($paymentMethod);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment method deleted.')]);

        return back();
    }
}
