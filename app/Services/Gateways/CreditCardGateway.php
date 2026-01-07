<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class CreditCardGateway implements PaymentGatewayInterface
{
    public function charge(float $amount, array $paymentDetails): array
    {
        // Mock processing logic
        // In real world, use Stripe/Authorize.net SDK
        
        $success = true; // Randomize or force success for demo
        
        if ($success) {
            return [
                'status' => 'successful',
                'transaction_id' => 'CC-' . Str::uuid(),
                'details' => [
                    'message' => 'Credit card charged successfully',
                    'last4' => substr($paymentDetails['card_number'] ?? '0000', -4)
                ]
            ];
        }

        return [
            'status' => 'failed',
            'transaction_id' => null,
            'details' => ['message' => 'Card declined']
        ];
    }
}
