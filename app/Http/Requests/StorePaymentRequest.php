<?php

namespace App\Http\Requests;

class StorePaymentRequest extends BaseApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => 'required|exists:orders,id',
            'payment_method' => 'required|string|in:credit_card,paypal',
            'details' => 'required|array',
        ];
    }
}
