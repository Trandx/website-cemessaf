<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Album;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Album> */
class AlbumFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(2),
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }
}
