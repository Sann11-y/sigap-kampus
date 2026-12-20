<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'building_name',
    'floor',
    'room_name',
    'is_active',
])]
/** Master lokasi gedung, lantai, & ruangan (nonaktif lewat is_active). */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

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
     * Laporan fasilitas yang merujuk ke lokasi ini.
     *
     * @return HasMany<FacilityReport, $this>
     */
    public function facilityReports(): HasMany
    {
        return $this->hasMany(FacilityReport::class, 'location_id');
    }

    /**
     * Barang Lost & Found yang merujuk ke lokasi ini.
     *
     * @return HasMany<LostFoundItem, $this>
     */
    public function lostFoundItems(): HasMany
    {
        return $this->hasMany(LostFoundItem::class, 'location_id');
    }

    /**
     * Filter hanya lokasi aktif.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
