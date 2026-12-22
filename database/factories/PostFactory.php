<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'news',
            'title' => fake()->unique()->sentence(5),
            'excerpt' => fake()->sentence(),
            'body' => fake()->paragraphs(3, true),
            'status' => ContentStatus::Published,
            'published_at' => now()->subHour(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ContentStatus::Draft, 'published_at' => null]);
    }

    public function event(): static
    {
        return $this->state(fn () => ['type' => 'event', 'event_starts_at' => now()->addWeek(), 'event_location' => 'Douala']);
    }
}
