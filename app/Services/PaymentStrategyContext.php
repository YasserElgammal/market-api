<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Gateways\CreditCardGateway;
use App\Services\Gateways\PaypalGateway;
use Exception;

class PaymentStrategyContext
{
    public function getGateway(string $method): PaymentGatewayInterface
    {
        return match ($method) {
            'credit_card' => new CreditCardGateway(),
            'paypal' => new PaypalGateway(),
            default => throw new Exception("Unsupported payment method: $method"),
        };
    }
}
