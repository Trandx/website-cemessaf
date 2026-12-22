<?php

namespace Database\Factories;

use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Site> */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        $city = fake()->unique()->city();

        return [
            'name' => 'CEMESSAF '.$city,
            'city' => $city,
            'neighborhood' => fake()->streetName(),
            'address' => fake()->streetAddress(),
            'summary' => fake()->sentence(),
            'phones' => ['+237 6'.fake()->numerify('## ## ## ##')],
            'emails' => [fake()->safeEmail()],
            'specialties' => ['Ophtalmologie'],
            'latitude' => 4.05, 'longitude' => 9.7,
            'is_active' => true,
        ];
    }
}
