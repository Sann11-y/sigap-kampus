<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building_name' => 'Gedung '.fake()->randomElement(['A', 'B', 'C', 'D', 'Perpustakaan']),
            'floor' => 'Lantai '.fake()->numberBetween(1, 5),
            'room_name' => 'Ruang '.fake()->unique()->bothify('?###'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
