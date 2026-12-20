<?php

namespace App\Models;

use Database\Factories\ItemClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'item_id',
    'claimant_id',
    'verified_by',
    'secret_proof_description',
    'ownership_proof_photo',
    'status',
    'admin_verification_note',
    'handed_over_at',
])]
#[Hidden([
    'secret_proof_description',
])]
/** Pengajuan klaim kepemilikan barang; secret_proof_description dienkripsi AES-256 & disembunyikan. */
class ItemClaim extends Model
{
    /** @use HasFactory<ItemClaimFactory> */
    use HasFactory;

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Enkripsi AES-256-CBC di sisi PHP agar kunci APP_KEY tidak pernah masuk query log MySQL.
            'secret_proof_description' => 'encrypted',
            'handed_over_at' => 'datetime',
        ];
    }

    /**
     * Barang Lost & Found yang sedang diklaim.
     *
     * @return BelongsTo<LostFoundItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LostFoundItem::class, 'item_id');
    }

    /**
     * Pengguna yang mengajukan klaim kepemilikan.
     *
     * @return BelongsTo<User, $this>
     */
    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    /**
     * Admin Sarpras yang memverifikasi klaim ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Filter klaim berdasarkan status verifikasi.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function withStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Filter klaim milik pengguna tertentu.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function claimedBy(Builder $query, int $userId): Builder
    {
        return $query->where('claimant_id', $userId);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_VERIFIKASI;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_DITOLAK => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'bg-sigap-success-soft text-sigap-on-success-soft',
            self::STATUS_DITOLAK => 'bg-sigap-error-soft text-sigap-on-error-soft',
            default => 'bg-sigap-warning-soft text-sigap-on-warning-soft',
        };
    }
}
