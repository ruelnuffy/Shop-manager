<?php

namespace Database\Factories;

use App\Enums\LeadStage;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'business_name' => fake()->company(),
            'phone' => '080'.fake()->numerify('########'),
            'source' => fake()->randomElement(['Instagram', 'WhatsApp Group', 'Referral', 'Twitter']),
            'stage' => LeadStage::New,
            'pain_point' => null,
            'tool_they_used' => null,
            'price_quoted' => 5000,
            'amount_paid' => 0,
            'next_follow_up_at' => null,
            'notes' => null,
        ];
    }

    public function dueToday(): static
    {
        return $this->state(fn (): array => [
            'next_follow_up_at' => now()->subHour(),
        ]);
    }

    public function paid(int $amount = 5000): static
    {
        return $this->state(fn (): array => [
            'stage' => LeadStage::Paid,
            'amount_paid' => $amount,
            'next_follow_up_at' => now()->addMonths(2)->subDays(7),
        ]);
    }
}
