<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Video> */
class VideoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->sentence(3),
            'youtube_id' => 'aqz-KE-bpKQ',
            'description' => fake()->sentence(),
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }
}
