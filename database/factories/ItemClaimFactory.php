<?php

namespace Database\Factories;

use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemClaim>
 */
class ItemClaimFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => LostFoundItem::factory()->found(),
            'claimant_id' => User::factory()->pelaporMahasiswa(),
            'verified_by' => null,
            'secret_proof_description' => 'Terdapat stiker khusus di bagian dalam dan nomor seri '.fake()->bothify('SN-####-??'),
            'ownership_proof_photo' => null,
            'status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI,
            'admin_verification_note' => null,
            'handed_over_at' => null,
        ];
    }

    public function approved(?User $admin = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'verified_by' => $admin?->id ?? User::factory()->admin(),
            'status' => ItemClaim::STATUS_DISETUJUI,
            'admin_verification_note' => 'Bukti rahasia sesuai dengan fisik barang.',
            'handed_over_at' => now(),
        ]);
    }

    public function rejected(?User $admin = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'verified_by' => $admin?->id ?? User::factory()->admin(),
            'status' => ItemClaim::STATUS_DITOLAK,
            'admin_verification_note' => 'Ciri-ciri rahasia yang disebutkan tidak sesuai.',
            'handed_over_at' => null,
        ]);
    }
}
