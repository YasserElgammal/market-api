<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    /**
     * Process the payment.
     *
     * @param float $amount
     * @param array $paymentDetails
     * @return array Respose with status, transaction_id, and raw data
     */
    public function charge(float $amount, array $paymentDetails): array;
}
