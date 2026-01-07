<?php

namespace Tests\Unit;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PaymentStrategyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_processes_payment_successfully()
    {
        // Arrange
        $order = Order::factory()->create([
            'total_amount' => 100,
            'status' => 'pending'
        ]);

        $paymentDetails = ['card_number' => '1234567890123456'];
        $method = 'credit_card';

        // Mock Gateway
        $gatewayMock = Mockery::mock(PaymentGatewayInterface::class);
        $gatewayMock->shouldReceive('charge')
            ->once()
            ->with(100, $paymentDetails)
            ->andReturn([
                'status' => 'successful',
                'transaction_id' => 'TXN-123',
                'details' => ['message' => 'Success']
            ]);

        // Mock Strategy Context
        $strategyContextMock = Mockery::mock(PaymentStrategyContext::class);
        $strategyContextMock->shouldReceive('getGateway')
            ->once()
            ->with($method)
            ->andReturn($gatewayMock);

        $paymentService = new PaymentService($strategyContextMock);

        // Act
        $payment = $paymentService->processPayment($order, $method, $paymentDetails);

        // Assert
        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals('successful', $payment->status);
        $this->assertEquals('TXN-123', $payment->transaction_id);
        $this->assertEquals(100, $payment->amount);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'paid'
        ]);
    }

    public function test_it_throws_exception_if_order_already_paid()
    {
        $order = Order::factory()->create(['status' => 'paid']);

        $strategyContextMock = Mockery::mock(PaymentStrategyContext::class);
        $paymentService = new PaymentService($strategyContextMock);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Order is already paid.");

        $paymentService->processPayment($order, 'credit_card', []);
    }

    public function test_it_records_failed_payment()
    {
        // Arrange
        $order = Order::factory()->create([
            'total_amount' => 100,
            'status' => 'pending'
        ]);

        $paymentDetails = [];
        $method = 'credit_card';

        // Mock Gateway
        $gatewayMock = Mockery::mock(PaymentGatewayInterface::class);
        $gatewayMock->shouldReceive('charge')
            ->once()
            ->andReturn([
                'status' => 'failed',
                'transaction_id' => null,
                'details' => ['message' => 'Failed']
            ]);

        // Mock Strategy Context
        $strategyContextMock = Mockery::mock(PaymentStrategyContext::class);
        $strategyContextMock->shouldReceive('getGateway')
            ->once()
            ->with($method)
            ->andReturn($gatewayMock);

        $paymentService = new PaymentService($strategyContextMock);

        // Act
        $payment = $paymentService->processPayment($order, $method, $paymentDetails);

        // Assert
        $this->assertEquals('failed', $payment->status);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending' // Should remain pending
        ]);
    }
}
