<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\ApplicationFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationFile>
 */
class ApplicationFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'original_name' => fake()->word().'.pdf',
            'path' => 'application-files/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => fake()->numberBetween(1000, 2000000),
        ];
    }
}
