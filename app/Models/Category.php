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
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const TYPE_FASILITAS = 'fasilitas';

    public const TYPE_BARANG = 'barang';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Facility reports belonging to this category.
     *
     * @return HasMany<FacilityReport, $this>
     */
    public function facilityReports(): HasMany
    {
        return $this->hasMany(FacilityReport::class, 'category_id');
    }

    /**
     * Lost and found items belonging to this category.
     *
     * @return HasMany<LostFoundItem, $this>
     */
    public function lostFoundItems(): HasMany
    {
        return $this->hasMany(LostFoundItem::class, 'category_id');
    }

    /**
     * Scope query to active categories only.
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
     * Scope query to a specific category type.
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
