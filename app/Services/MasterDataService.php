<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MasterDataService
{
    /**
     * Paginate master locations with optional status and search filters.
     *
     * @param  array{status?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, Location>
     */
    public function paginateLocations(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Location::query()
            ->withCount(['facilityReports', 'lostFoundItems']);

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('building_name', 'like', $likePattern)
                    ->orWhere('floor', 'like', $likePattern)
                    ->orWhere('room_name', 'like', $likePattern);
            });
        }

        return $query
            ->orderByDesc('is_active')
            ->orderBy('building_name')
            ->orderBy('floor')
            ->orderBy('room_name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new campus location record.
     *
     * @param  array{building_name: string, floor: string, room_name: string, is_active?: bool}  $data
     */
    public function createLocation(array $data): Location
    {
        return Location::query()->create([
            'building_name' => trim($data['building_name']),
            'floor' => trim($data['floor']),
            'room_name' => trim($data['room_name']),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * Update an existing campus location record.
     *
     * @param  array{building_name: string, floor: string, room_name: string, is_active?: bool}  $data
     */
    public function updateLocation(Location $location, array $data): Location
    {
        $location->update([
            'building_name' => trim($data['building_name']),
            'floor' => trim($data['floor']),
            'room_name' => trim($data['room_name']),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $location->is_active,
        ]);

        return $location->refresh();
    }

    /**
     * Toggle soft deactivation state (is_active = 0/1) on a location without using DELETE.
     */
    public function toggleLocationActive(Location $location): Location
    {
        $location->update([
            'is_active' => ! $location->is_active,
        ]);

        return $location->refresh();
    }

    /**
     * Paginate master categories with optional type, status, and search filters.
     *
     * @param  array{type?: string, status?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, Category>
     */
    public function paginateCategories(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Category::query()
            ->withCount(['facilityReports', 'lostFoundItems']);

        $type = (string) ($filters['type'] ?? '');
        if (in_array($type, [Category::TYPE_FASILITAS, Category::TYPE_BARANG], true)) {
            $query->ofType($type);
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('name', 'like', $likePattern)
                    ->orWhere('description', 'like', $likePattern);
            });
        }

        return $query
            ->orderByDesc('is_active')
            ->orderBy('type')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new category record.
     *
     * @param  array{name: string, type: string, description?: string|null, is_active?: bool}  $data
     */
    public function createCategory(array $data): Category
    {
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? trim((string) $data['description'])
            : null;

        return Category::query()->create([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'description' => $description,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * Update an existing category record.
     *
     * @param  array{name: string, type: string, description?: string|null, is_active?: bool}  $data
     */
    public function updateCategory(Category $category, array $data): Category
    {
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? trim((string) $data['description'])
            : null;

        $category->update([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'description' => $description,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $category->is_active,
        ]);

        return $category->refresh();
    }

    /**
     * Toggle soft deactivation state (is_active = 0/1) on a category without using DELETE.
     */
    public function toggleCategoryActive(Category $category): Category
    {
        $category->update([
            'is_active' => ! $category->is_active,
        ]);

        return $category->refresh();
    }
}
