<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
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
            'type' => Notification::TYPE_FASILITAS,
            'title' => fake()->sentence(4),
            'message' => fake()->sentence(12),
            'reference_code' => 'FAC-'.now()->format('Ym').'-'.fake()->numerify('###'),
            'target_url' => '/pelapor/fasilitas',
            'is_read' => false,
        ];
    }

    public function read(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_read' => true,
        ]);
    }
}
