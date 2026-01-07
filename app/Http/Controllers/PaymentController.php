<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\GetPaymentsRequest;
use App\Services\PaymentService;
use App\Services\OrderService;
use App\Traits\ApiResponse;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PaymentService $paymentService,
        private OrderService $orderService
    ) {}

    public function store(StorePaymentRequest $request)
    {
        try {
            $order = $this->orderService->getOrder($request->order_id);

            // Check ownership? Usually yes.
            if ($order->user_id !== auth()->id()) {
                return $this->failResponse('Unauthorized', null, 403);
            }

            $payment = $this->paymentService->processPayment(
                $order,
                $request->payment_method,
                $request->details
            );

            if ($payment->status === 'successful') {
                return $this->successReponse('Payment processed successfully', $payment);
            }

            return $this->failResponse('Payment failed', $payment, 400);
        } catch (\Exception $e) {
            return $this->failResponse($e->getMessage(), null, 500);
        }
    }

    public function index(GetPaymentsRequest $request)
    {
        $order = $this->orderService->getOrder($request->order_id);

        if ($order->user_id !== auth()->id()) {
            return $this->failResponse('Unauthorized', null, 403);
        }

        return $this->successReponse('Payments retrieved', $this->paymentService->getPaymentsForOrder($order));
    }
}
