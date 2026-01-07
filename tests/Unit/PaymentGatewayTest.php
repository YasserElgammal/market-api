<?php

namespace Tests\Unit;

use App\Services\Gateways\CreditCardGateway;
use App\Services\Gateways\PaypalGateway;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    public function test_credit_card_gateway_processes_successful_payment()
    {
        $gateway = new CreditCardGateway();

        $details = [
            'card_number' => '4242424242424242',
            'cvv' => '123',
            'expiry' => '12/25'
        ];

        $result = $gateway->charge(100.00, $details);

        $this->assertEquals('successful', $result['status']);
        $this->assertNotNull($result['transaction_id']);
        $this->assertStringStartsWith('CC-', $result['transaction_id']);
        $this->assertArrayHasKey('details', $result);
        $this->assertEquals('4242', $result['details']['last4']); // Last 4 digits of card number
        $this->assertEquals('Credit card charged successfully', $result['details']['message']);
    }

    public function test_credit_card_gateway_returns_correct_structure()
    {
        $gateway = new CreditCardGateway();

        $result = $gateway->charge(50.00, ['card_number' => '1234']);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertArrayHasKey('details', $result);
    }

    public function test_paypal_gateway_processes_successful_payment()
    {
        $gateway = new PaypalGateway();

        $details = [
            'email' => 'customer@example.com'
        ];

        $result = $gateway->charge(200.00, $details);

        $this->assertEquals('successful', $result['status']);
        $this->assertNotNull($result['transaction_id']);
        $this->assertStringStartsWith('PAYPAL-', $result['transaction_id']); // Changed from 'PP-'
        $this->assertArrayHasKey('details', $result);
        $this->assertEquals('PayPal payment processed', $result['details']['message']); // Changed message
    }

    public function test_paypal_gateway_returns_correct_structure()
    {
        $gateway = new PaypalGateway();

        $result = $gateway->charge(75.50, ['email' => 'test@test.com']);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertArrayHasKey('details', $result);
    }

    public function test_different_gateways_return_unique_transaction_ids()
    {
        $ccGateway = new CreditCardGateway();
        $ppGateway = new PaypalGateway();

        $ccResult = $ccGateway->charge(100, ['card_number' => '4242']);
        $ppResult = $ppGateway->charge(100, ['email' => 'test@test.com']);

        $this->assertNotEquals($ccResult['transaction_id'], $ppResult['transaction_id']);
        $this->assertStringStartsWith('CC-', $ccResult['transaction_id']);
        $this->assertStringStartsWith('PAYPAL-', $ppResult['transaction_id']); // Changed from 'PP-'
    }
}
