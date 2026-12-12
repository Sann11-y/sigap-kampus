<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => User::factory(),
            'db_user' => 'sigap_app@localhost',
            'table_name' => 'facility_reports',
            'record_id' => fake()->numberBetween(1, 100),
            'old_values' => null,
            'new_values' => ['route' => '/pelapor/fasilitas/1'],
            'ip_address' => fake()->ipv4(),
            'created_at' => now(),
        ];
    }
}
