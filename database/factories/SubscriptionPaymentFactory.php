<?php

namespace Database\Factories;

use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    protected $model = SubscriptionPayment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'user_id' => null,
            'recorded_by' => null,
            'payer_name' => fake()->name(),
            'payer_email' => fake()->safeEmail(),
            'payer_phone' => fake()->phoneNumber(),
            'plan' => fake()->randomElement(['starter', 'pro', 'enterprise']),
            'billing_cycle' => 'monthly',
            'amount' => 5000.00,
            'payment_channel' => fake()->randomElement(['paystack', 'whatsapp']),
            'reference' => 'SUB-'.strtoupper(fake()->bothify('????####')),
            'paid_at' => now(),
            'notes' => null,
        ];
    }
}
