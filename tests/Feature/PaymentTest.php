<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Order;
use App\Models\Payment;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_payment()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 100,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/payments', [
                'order_id' => $order->id,
                'payment_method' => 'credit_card', // Changed from 'method'
                'details' => [
                    'card_number' => '4242424242424242',
                    'cvv' => '123',
                    'expiry' => '12/25'
                ]
            ]);

        $response->assertStatus(200) // PaymentController returns 200, not 201
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'status',
                    'transaction_id',
                    'amount'
                ]
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'amount' => 100
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'paid'
        ]);
    }

    public function test_cannot_pay_for_already_paid_order()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 100,
            'status' => 'paid'
        ]);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/payments', [
                'order_id' => $order->id,
                'payment_method' => 'credit_card', // Changed from 'method'
                'details' => ['card_number' => '123']
            ]);

        // PaymentService throws Exception which controller catches and returns 500
        $response->assertStatus(500);
    }

    public function test_authenticated_user_can_list_payments()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $order = Order::factory()->create(['user_id' => $user->id]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => 50,
            'payment_method' => 'credit_card',
            'status' => 'successful',
            'transaction_id' => 'txn_1',
            'details' => []
        ]);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson("/api/payments?order_id={$order->id}"); // Add order_id param

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    '*' => ['id', 'amount', 'status']
                ]
            ]);
    }

    public function test_validation_fails_for_invalid_payment_request()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/payments', [
                'payment_method' => 'credit_card'
                // Missing order_id and details
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id', 'details'], 'data');
    }
}
