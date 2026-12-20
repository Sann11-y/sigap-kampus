<?php

namespace App\Services;

use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Layanan pengajuan & verifikasi klaim barang (enkripsi bukti rahasia AES-256 via Model Cast). */
class ItemClaimService
{
    /**
     * @var array<int, string>
     */
    public const FILTERABLE_STATUSES = [
        ItemClaim::STATUS_MENUNGGU_VERIFIKASI,
        ItemClaim::STATUS_DISETUJUI,
        ItemClaim::STATUS_DITOLAK,
    ];

    /**
     * Paginasi klaim milik pelapor tertentu (cakupan Anti-IDOR).
     *
     * @param  array{status?: string}  $filters
     * @return LengthAwarePaginator<int, ItemClaim>
     */
    public function paginateReporterClaims(User $reporter, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = ItemClaim::query()
            ->claimedBy($reporter->id)
            ->with([
                'item:id,item_code,item_name,type,status,storage_location,item_photo_path,location_id,category_id',
                'item.location:id,building_name,floor,room_name',
                'item.category:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $status = $filters['status'] ?? '';
        if (in_array($status, self::FILTERABLE_STATUSES, true)) {
            $query->withStatus($status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Paginasi antrean klaim Admin; sengaja tidak memilih secret_proof_description di tampilan daftar.
     *
     * @param  array{status?: string}  $filters
     * @return LengthAwarePaginator<int, ItemClaim>
     */
    public function paginateAdminClaims(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = ItemClaim::query()
            ->select([
                'id',
                'item_id',
                'claimant_id',
                'verified_by',
                'ownership_proof_photo',
                'status',
                'admin_verification_note',
                'handed_over_at',
                'created_at',
                'updated_at',
            ])
            ->with([
                'item:id,item_code,item_name,type,status,storage_location',
                'claimant:id,name,identity_number,email,reporter_type',
                'verifier:id,name',
            ])
            ->orderByRaw("CASE status WHEN 'menunggu_verifikasi' THEN 1 WHEN 'disetujui' THEN 2 ELSE 3 END ASC")
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $status = $filters['status'] ?? '';
        if (in_array($status, self::FILTERABLE_STATUSES, true)) {
            $query->withStatus($status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Hitung ringkasan status antrean klaim untuk Admin Sarpras.
     *
     * @return array{pending: int, approved: int, rejected: int, total: int}
     */
    public function getAdminClaimMetrics(): array
    {
        $summary = ItemClaim::query()
            ->selectRaw(<<<'SQL'
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END), 0) AS approved,
                COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) AS rejected
            SQL)
            ->first();

        return [
            'total' => (int) ($summary->total ?? 0),
            'pending' => (int) ($summary->pending ?? 0),
            'approved' => (int) ($summary->approved ?? 0),
            'rejected' => (int) ($summary->rejected ?? 0),
        ];
    }

    /** Simpan pengajuan klaim baru dengan bukti rahasia terenkripsi & kabari Admin aktif. */
    public function submitClaim(
        User $claimant,
        LostFoundItem $item,
        string $secretProofDescription,
        ?UploadedFile $ownershipProofPhoto = null,
    ): ItemClaim {
        $photoPath = $ownershipProofPhoto !== null
            ? $this->storeOwnershipProofPhoto($ownershipProofPhoto)
            : null;

        try {
            return DB::transaction(function () use ($claimant, $item, $secretProofDescription, $photoPath): ItemClaim {
                $lockedItem = LostFoundItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

                $claim = ItemClaim::query()->create([
                    'item_id' => $lockedItem->id,
                    'claimant_id' => $claimant->id,
                    'verified_by' => null,
                    'secret_proof_description' => trim($secretProofDescription),
                    'ownership_proof_photo' => $photoPath,
                    'status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI,
                    'admin_verification_note' => null,
                    'handed_over_at' => null,
                ]);

                if ($lockedItem->status === LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS) {
                    $lockedItem->update([
                        'status' => LostFoundItem::STATUS_PROSES_KLAIM,
                    ]);
                }

                $activeAdminIds = User::query()
                    ->active()
                    ->withRole(User::ROLE_ADMIN)
                    ->pluck('id');

                foreach ($activeAdminIds as $adminId) {
                    Notification::query()->create([
                        'user_id' => $adminId,
                        'type' => Notification::TYPE_LOST_FOUND,
                        'title' => 'Pengajuan Klaim Barang Baru',
                        'message' => "Pengajuan klaim baru diterima untuk barang {$lockedItem->item_code} ({$lockedItem->item_name}). Silakan verifikasi bukti rahasia di panel Admin.",
                        'reference_code' => $lockedItem->item_code,
                        'target_url' => route('admin.claims.show', $claim, false),
                        'is_read' => false,
                    ]);
                }

                return $claim->refresh();
            });
        } catch (\Throwable $exception) {
            // Hapus foto bukti jika transaksi DB gagal agar tidak meninggalkan file yatim.
            if ($photoPath !== null && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /** Putuskan klaim (setujui otomatis tolak klaim saingan & tutup status barang) tanpa pernah mencatat bukti rahasia. */
    public function verifyClaim(
        User $admin,
        ItemClaim $claim,
        string $decision,
        ?string $verificationNote = null,
    ): ItemClaim {
        $cleanNote = $verificationNote !== null && trim($verificationNote) !== ''
            ? trim($verificationNote)
            : null;

        return DB::transaction(function () use ($admin, $claim, $decision, $cleanNote): ItemClaim {
            $lockedClaim = ItemClaim::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();
            $lockedItem = LostFoundItem::query()->whereKey($lockedClaim->item_id)->lockForUpdate()->firstOrFail();

            if ($decision === ItemClaim::STATUS_DISETUJUI) {
                $lockedClaim->update([
                    'verified_by' => $admin->id,
                    'status' => ItemClaim::STATUS_DISETUJUI,
                    'admin_verification_note' => $cleanNote ?? 'Bukti kepemilikan cocok dengan fisik barang.',
                    'handed_over_at' => now(),
                ]);

                $lockedItem->update([
                    'status' => LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN,
                ]);

                Notification::query()->create([
                    'user_id' => $lockedClaim->claimant_id,
                    'type' => Notification::TYPE_LOST_FOUND,
                    'title' => 'Klaim Barang Disetujui',
                    'message' => "Klaim Anda untuk barang {$lockedItem->item_code} ({$lockedItem->item_name}) telah disetujui oleh Admin Sarpras. Status barang kini Sudah Dikembalikan.",
                    'reference_code' => $lockedItem->item_code,
                    'target_url' => route('pelapor.claims.index', [], false),
                    'is_read' => false,
                ]);

                $otherPendingClaims = ItemClaim::query()
                    ->where('item_id', $lockedItem->id)
                    ->where('id', '!=', $lockedClaim->id)
                    ->withStatus(ItemClaim::STATUS_MENUNGGU_VERIFIKASI)
                    ->get();

                foreach ($otherPendingClaims as $otherClaim) {
                    $otherClaim->update([
                        'verified_by' => $admin->id,
                        'status' => ItemClaim::STATUS_DITOLAK,
                        'admin_verification_note' => 'Barang telah diserahkan kepada pemilik sah yang terverifikasi.',
                        'handed_over_at' => null,
                    ]);

                    Notification::query()->create([
                        'user_id' => $otherClaim->claimant_id,
                        'type' => Notification::TYPE_LOST_FOUND,
                        'title' => 'Klaim Barang Ditolak',
                        'message' => "Klaim Anda untuk barang {$lockedItem->item_code} ({$lockedItem->item_name}) tidak dapat disetujui karena barang telah diserahkan kepada pemilik sah yang terverifikasi.",
                        'reference_code' => $lockedItem->item_code,
                        'target_url' => route('pelapor.claims.index', [], false),
                        'is_read' => false,
                    ]);
                }

                return $lockedClaim->refresh();
            }

            $lockedClaim->update([
                'verified_by' => $admin->id,
                'status' => ItemClaim::STATUS_DITOLAK,
                'admin_verification_note' => $cleanNote,
                'handed_over_at' => null,
            ]);

            $remainingPending = ItemClaim::query()
                ->where('item_id', $lockedItem->id)
                ->withStatus(ItemClaim::STATUS_MENUNGGU_VERIFIKASI)
                ->exists();

            if (! $remainingPending && $lockedItem->status === LostFoundItem::STATUS_PROSES_KLAIM) {
                $lockedItem->update([
                    'status' => LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS,
                ]);
            }

            Notification::query()->create([
                'user_id' => $lockedClaim->claimant_id,
                'type' => Notification::TYPE_LOST_FOUND,
                'title' => 'Klaim Barang Ditolak',
                'message' => "Klaim Anda untuk barang {$lockedItem->item_code} ({$lockedItem->item_name}) ditolak oleh Admin Sarpras. Alasan: {$cleanNote}",
                'reference_code' => $lockedItem->item_code,
                'target_url' => route('pelapor.claims.index', [], false),
                'is_read' => false,
            ]);

            return $lockedClaim->refresh();
        });
    }

    /** Simpan foto bukti kepemilikan opsional ke disk public dengan nama UUID acak. */
    public function storeOwnershipProofPhoto(UploadedFile $photo): string
    {
        $extension = strtolower($photo->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $photo->storeAs('lost-found/claims', $filename, 'public');
    }
}
