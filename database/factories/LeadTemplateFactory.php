<?php

namespace Database\Factories;

use App\Models\LeadTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeadTemplate>
 */
class LeadTemplateFactory extends Factory
{
    protected $model = LeadTemplate::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'step_key' => fake()->unique()->slug(2, '_'),
            'title' => fake()->words(3, true),
            'body' => 'Hey {{name}}, '.fake()->sentence(),
            'sort_order' => fake()->numberBetween(1, 50),
            'is_active' => true,
        ];
    }
}
