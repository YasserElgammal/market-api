<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Order;

class OrderTest extends TestCase
{
    use RefreshDatabase;



    public function test_authenticated_user_can_create_order()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $product = \App\Models\Product::factory()->create([
            'price' => 50,
            'stock' => 10
        ]);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2]
                ]
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'data' => ['id', 'status', 'total_amount']
                ]
            ]);

        $this->assertDatabaseHas('orders', ['total_amount' => 100]); // 2 * 50
    }

    public function test_authenticated_user_can_list_orders()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        Order::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'data' => [
                        '*' => ['id', 'status', 'total_amount']
                    ],
                    'links',
                    'meta'
                ]
            ]);
    }

    public function test_authenticated_user_can_view_order()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $order = Order::factory()->create(['user_id' => $user->id]);

        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'data' => ['id', 'status', 'total_amount', 'items']
                ]
            ]);
    }

    public function test_authenticated_user_can_update_order()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $product = \App\Models\Product::factory()->create([
            'price' => 100,
            'stock' => 50
        ]);

        // Create order through the API first
        $createResponse = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1]
                ]
            ]);

        $orderId = $createResponse->json('data.data.id'); // Fix extraction path

        // Now update it
        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->putJson("/api/orders/{$orderId}", [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3]
                ]
            ]);

        $response->assertStatus(200);

        // Check if total amount was updated (3 * 100 = 300)
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'total_amount' => 300
        ]);
    }

    public function test_cannot_update_paid_order()
    {
        $user = User::factory()->create();
        $token = auth('api')->login($user);

        $product = \App\Models\Product::factory()->create([
            'price' => 100,
            'stock' => 50
        ]);

        // Create order
        $createResponse = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->postJson('/api/orders', [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1]
                ]
            ]);

        $orderId = $createResponse->json('data.data.id'); // Fix extraction path

        // Mark as paid
        Order::find($orderId)->update(['status' => 'paid']);

        // Try to update
        $response = $this->withHeaders(['Authorization' => "Bearer $token"])
            ->putJson("/api/orders/{$orderId}", [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3]
                ]
            ]);

        // Should fail because order is paid (OrderService throws Exception)
        $response->assertStatus(500);
    }
}
