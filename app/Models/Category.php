<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'type',
    'description',
    'is_active',
])]
/** Master kategori laporan fasilitas & barang (nonaktif lewat is_active). */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const TYPE_FASILITAS = 'fasilitas';

    public const TYPE_BARANG = 'barang';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Laporan fasilitas yang memakai kategori ini.
     *
     * @return HasMany<FacilityReport, $this>
     */
    public function facilityReports(): HasMany
    {
        return $this->hasMany(FacilityReport::class, 'category_id');
    }

    /**
     * Barang Lost & Found yang memakai kategori ini.
     *
     * @return HasMany<LostFoundItem, $this>
     */
    public function lostFoundItems(): HasMany
    {
        return $this->hasMany(LostFoundItem::class, 'category_id');
    }

    /**
     * Filter hanya kategori aktif.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter berdasarkan jenis kategori (fasilitas atau barang).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function ofType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
