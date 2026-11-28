<?php

namespace Database\Factories;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Models\Call;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Call>
 */
class CallFactory extends Factory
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
            'url' => fake()->url(),
            'deadline' => fake()->dateTimeBetween('+1 week', '+3 months'),
            'max_amount_eur' => fake()->randomElement([null, 2000, 5000, 10000, 25000]),
            'region' => fake()->randomElement(Region::cases()),
            'individuals_eligible' => Eligibility::Yes,
            'projects' => fake()->randomElements(Project::cases(), fake()->numberBetween(1, 2)),
            'notes' => null,
        ];
    }

    /**
     * A call that is closed to private individuals.
     */
    public function ineligible(): static
    {
        return $this->state(fn (): array => ['individuals_eligible' => Eligibility::No]);
    }

    /**
     * A call where it is not yet clear whether private individuals can apply.
     */
    public function unclearEligibility(): static
    {
        return $this->state(fn (): array => ['individuals_eligible' => Eligibility::Unclear]);
    }
}
