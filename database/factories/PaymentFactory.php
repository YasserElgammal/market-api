<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'transaction_id' => $this->faker->uuid(),
            'payment_method' => $this->faker->randomElement(['credit_card', 'paypal']),
            'amount' => $this->faker->randomFloat(2, 10, 500),
            'status' => 'successful',
            'details' => ['message' => 'Payment processed successfully'],
        ];
    }
}
