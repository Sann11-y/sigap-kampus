<?php

namespace App\Models;

use Database\Factories\LostFoundItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'item_code',
    'reporter_id',
    'location_id',
    'category_id',
    'type',
    'item_name',
    'public_description',
    'incident_date',
    'storage_location',
    'item_photo_path',
    'status',
])]
/** Data barang hilang dan temuan beserta aturan klaim & status pengembalian. */
class LostFoundItem extends Model
{
    /** @use HasFactory<LostFoundItemFactory> */
    use HasFactory;

    public const TYPE_LOST = 'lost';

    public const TYPE_FOUND = 'found';

    public const STATUS_DICARI = 'dicari';

    public const STATUS_DIAMANKAN_DI_SARPRAS = 'diamankan_di_sarpras';

    public const STATUS_PROSES_KLAIM = 'proses_klaim';

    public const STATUS_SUDAH_DIKEMBALIKAN = 'sudah_dikembalikan';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
        ];
    }

    /**
     * Pengguna pemosting barang (jangan diekspos ke kueri katalog publik).
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Lokasi tempat barang hilang atau ditemukan.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * Kategori barang.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Daftar pengajuan klaim untuk barang ini.
     *
     * @return HasMany<ItemClaim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(ItemClaim::class, 'item_id');
    }

    /**
     * Filter berdasarkan tipe barang (lost atau found).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function ofType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Filter berdasarkan status barang.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function withStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function isClaimable(): bool
    {
        return $this->type === self::TYPE_FOUND
            && in_array($this->status, [self::STATUS_DIAMANKAN_DI_SARPRAS, self::STATUS_PROSES_KLAIM], true);
    }

    public function isEditableByReporter(): bool
    {
        return $this->status !== self::STATUS_SUDAH_DIKEMBALIKAN;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_FOUND => 'Barang Temuan',
            default => 'Barang Hilang',
        };
    }

    public function typeBadgeClass(): string
    {
        return match ($this->type) {
            self::TYPE_FOUND => 'bg-sigap-info-soft text-sigap-on-info-soft',
            default => 'bg-sigap-warning-soft text-sigap-on-warning-soft',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DICARI => 'Dicari',
            self::STATUS_DIAMANKAN_DI_SARPRAS => 'Diamankan di Sarpras',
            self::STATUS_PROSES_KLAIM => 'Proses Klaim',
            self::STATUS_SUDAH_DIKEMBALIKAN => 'Sudah Dikembalikan',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_SUDAH_DIKEMBALIKAN => 'bg-sigap-success-soft text-sigap-on-success-soft',
            self::STATUS_DIAMANKAN_DI_SARPRAS => 'bg-sigap-info-soft text-sigap-on-info-soft',
            self::STATUS_PROSES_KLAIM => 'bg-sigap-warning-soft text-sigap-on-warning-soft',
            default => 'bg-sigap-muted text-sigap-text-muted',
        };
    }
}
