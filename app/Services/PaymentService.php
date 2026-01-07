<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Exception;

class PaymentService
{
    public function __construct(private PaymentStrategyContext $strategyContext) {}

    public function processPayment(Order $order, string $method, array $details)
    {
        /*
        Payments only allowed for orders not in cancelled or already paid.
        I will check if order is NOT paid/cancelled.
        */

        if ($order->status === OrderStatus::PAID->value) {
            throw new Exception("Order is already paid.");
        }

        if ($order->status === OrderStatus::CANCELLED->value) {
            throw new Exception("Cannot pay for cancelled order.");
        }

        // Strategy Pattern to get gateway
        $gateway = $this->strategyContext->getGateway($method);

        // Process Payment
        $result = $gateway->charge($order->total_amount, $details);

        // Record Payment
        return DB::transaction(function () use ($order, $result, $method, $details) {
            $payment = Payment::create([
                'order_id' => $order->id,
                'transaction_id' => $result['transaction_id'] ?? 'FAILED-' . time(),
                'payment_method' => $method,
                'amount' => $order->total_amount,
                'status' => $result['status'],
                'details' => $result['details'],
            ]);

            if ($result['status'] === PaymentStatus::SUCCESSFUL->value) {
                $order->update(['status' => OrderStatus::PAID->value]);
            }

            return $payment;
        });
    }

    public function getPaymentsForOrder(Order $order)
    {
        return $order->payments;
    }
}
