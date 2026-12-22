<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Slide;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Slide> */
class SlideFactory extends Factory
{
    public function definition(): array
    {
        return [
            'placement' => 'home',
            'title' => fake()->sentence(4),
            'subtitle' => fake()->sentence(),
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }
}
