<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FacilityReport>
 */
class FacilityReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_code' => 'FAC-'.now()->format('Ym').'-'.fake()->unique()->numerify('###'),
            'reporter_id' => User::factory()->pelaporMahasiswa(),
            'location_id' => Location::factory(),
            'category_id' => Category::factory()->fasilitas(),
            'assigned_to' => null,
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'damage_photo_path' => null,
            'repair_proof_path' => null,
            'priority' => FacilityReport::PRIORITY_SEDANG,
            'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
            'admin_note' => null,
            'technician_note' => null,
            'rating' => null,
            'rating_comment' => null,
            'completed_at' => null,
        ];
    }

    public function assigned(?User $technician = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'assigned_to' => $technician?->id ?? User::factory()->petugas(),
            'status' => FacilityReport::STATUS_DITUGASKAN,
        ]);
    }

    public function completed(?int $rating = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'assigned_to' => $attributes['assigned_to'] ?? User::factory()->petugas(),
            'status' => FacilityReport::STATUS_SELESAI,
            'completed_at' => now(),
            'rating' => $rating,
        ]);
    }
}
