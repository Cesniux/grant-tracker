<?php

namespace Database\Factories;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Models\ExpectedCall;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpectedCall>
 */
class ExpectedCallFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'funder' => fake()->company().' Foundation',
            'title' => fake()->sentence(4),
            'url' => fake()->optional()->url(),
            'expected_month' => today()->addMonths(fake()->numberBetween(1, 20))->startOfMonth(),
            'max_amount_eur' => fake()->randomElement([null, 2000, 5000, 10000]),
            'region' => fake()->randomElement(Region::cases()),
            'individuals_eligible' => Eligibility::Yes,
            'projects' => fake()->randomElements(Project::cases(), fake()->numberBetween(1, 2)),
            'notes' => null,
        ];
    }

    /**
     * An expected call that is closed to private individuals.
     */
    public function ineligible(): static
    {
        return $this->state(fn (): array => ['individuals_eligible' => Eligibility::No]);
    }
}
