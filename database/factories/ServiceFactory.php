<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kind' => 'service',
            'title' => fake()->unique()->words(2, true),
            'summary' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }
}
