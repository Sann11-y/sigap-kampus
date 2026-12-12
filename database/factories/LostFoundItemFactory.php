<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Location;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LostFoundItem>
 */
class LostFoundItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_code' => 'LNF-'.now()->format('Ym').'-'.fake()->unique()->numerify('###'),
            'reporter_id' => User::factory()->pelaporMahasiswa(),
            'location_id' => Location::factory(),
            'category_id' => Category::factory()->barang(),
            'type' => LostFoundItem::TYPE_LOST,
            'item_name' => fake()->words(3, true),
            'public_description' => fake()->sentence(12),
            'incident_date' => fake()->dateTimeBetween('-14 days', 'now')->format('Y-m-d'),
            'storage_location' => null,
            'item_photo_path' => null,
            'status' => LostFoundItem::STATUS_DICARI,
        ];
    }

    public function found(?string $storageLocation = 'Pos Sarpras Gedung A Lantai 1'): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => LostFoundItem::TYPE_FOUND,
            'storage_location' => $storageLocation,
            'status' => LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS,
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN,
        ]);
    }
}
