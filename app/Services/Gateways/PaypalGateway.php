<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class PaypalGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, array $paymentDetails): array
    {
        // Mock logic for PayPal
        return [
            'status' => 'successful',
            'transaction_id' => 'PAYPAL-' . Str::uuid(),
            'details' => [
                'message' => 'PayPal payment processed',
                'payer_id' => $paymentDetails['payer_id'] ?? 'unknown'
            ]
        ];
    }
}
