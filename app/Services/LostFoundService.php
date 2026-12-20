<?php

namespace App\Services;

use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Layanan katalog publik, postingan pelapor, & pengelolaan admin untuk modul Lost & Found. */
class LostFoundService
{
    /**
     * @var array<int, string>
     */
    public const FILTERABLE_TYPES = [
        LostFoundItem::TYPE_FOUND,
        LostFoundItem::TYPE_LOST,
    ];

    /**
     * @var array<int, string>
     */
    public const FILTERABLE_STATUSES = [
        LostFoundItem::STATUS_DICARI,
        LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS,
        LostFoundItem::STATUS_PROSES_KLAIM,
        LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN,
    ];

    /**
     * Paginasi katalog publik — sengaja tidak memilih reporter_id agar identitas pelapor aman.
     *
     * @param  array{type?: string, status?: string, category_id?: int|string, q?: string}  $filters
     * @return LengthAwarePaginator<int, LostFoundItem>
     */
    public function paginatePublicCatalog(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = LostFoundItem::query()
            ->select([
                'id',
                'item_code',
                'location_id',
                'category_id',
                'type',
                'item_name',
                'public_description',
                'incident_date',
                'storage_location',
                'item_photo_path',
                'status',
                'created_at',
            ])
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
            ])
            ->orderByDesc('incident_date')
            ->orderByDesc('id');

        $this->applyCommonFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    /** Muat detail 1 barang publik tanpa kolom identitas pelapor. */
    public function loadPublicItem(int $itemId): ?LostFoundItem
    {
        return LostFoundItem::query()
            ->select([
                'id',
                'item_code',
                'location_id',
                'category_id',
                'type',
                'item_name',
                'public_description',
                'incident_date',
                'storage_location',
                'item_photo_path',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
            ])
            ->find($itemId);
    }

    /**
     * Paginasi barang yang diposting pelapor tertentu.
     *
     * @param  array{type?: string, status?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, LostFoundItem>
     */
    public function paginateReporterItems(User $reporter, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = LostFoundItem::query()
            ->where('reporter_id', $reporter->id)
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
            ])
            ->withCount('claims')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $this->applyCommonFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Paginasi katalog lengkap untuk manajemen Admin Sarpras.
     *
     * @param  array{type?: string, status?: string, category_id?: int|string, q?: string}  $filters
     * @return LengthAwarePaginator<int, LostFoundItem>
     */
    public function paginateAdminCatalog(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = LostFoundItem::query()
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
                'reporter:id,name,role,identity_number',
            ])
            ->withCount([
                'claims',
                'claims as pending_claims_count' => function (Builder $claimQuery): void {
                    $claimQuery->where('status', 'menunggu_verifikasi');
                },
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $this->applyCommonFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Buat data barang baru; storage_location hanya disimpan bila tipe barang = ditemukan.
     *
     * @param  array{
     *     type: string,
     *     location_id: int|string,
     *     category_id: int|string,
     *     item_name: string,
     *     public_description: string,
     *     incident_date: string,
     *     storage_location?: string|null
     * }  $data
     */
    public function createItem(User $actor, array $data, ?UploadedFile $photo = null): LostFoundItem
    {
        $type = $data['type'] === LostFoundItem::TYPE_FOUND
            ? LostFoundItem::TYPE_FOUND
            : LostFoundItem::TYPE_LOST;

        $storageLocation = $type === LostFoundItem::TYPE_FOUND
            ? trim((string) ($data['storage_location'] ?? ''))
            : null;

        $initialStatus = $type === LostFoundItem::TYPE_FOUND
            ? LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS
            : LostFoundItem::STATUS_DICARI;

        $photoPath = $photo !== null ? $this->storeItemPhoto($photo) : null;

        try {
            return DB::transaction(function () use ($actor, $data, $type, $storageLocation, $initialStatus, $photoPath): LostFoundItem {
                return LostFoundItem::query()->create([
                    'item_code' => $this->generateItemCode(),
                    'reporter_id' => $actor->id,
                    'location_id' => (int) $data['location_id'],
                    'category_id' => (int) $data['category_id'],
                    'type' => $type,
                    'item_name' => trim($data['item_name']),
                    'public_description' => trim($data['public_description']),
                    'incident_date' => $data['incident_date'],
                    'storage_location' => $storageLocation,
                    'item_photo_path' => $photoPath,
                    'status' => $initialStatus,
                ]);
            });
        } catch (\Throwable $exception) {
            if ($photoPath !== null && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /**
     * Perbarui data barang; perubahan status langsung hanya diizinkan untuk Admin.
     *
     * @param  array{
     *     type: string,
     *     location_id: int|string,
     *     category_id: int|string,
     *     item_name: string,
     *     public_description: string,
     *     incident_date: string,
     *     storage_location?: string|null,
     *     status?: string|null
     * }  $data
     */
    public function updateItem(
        LostFoundItem $item,
        array $data,
        ?UploadedFile $photo = null,
        bool $allowStatusUpdate = false,
    ): LostFoundItem {
        $type = $data['type'] === LostFoundItem::TYPE_FOUND
            ? LostFoundItem::TYPE_FOUND
            : LostFoundItem::TYPE_LOST;

        $storageLocation = $type === LostFoundItem::TYPE_FOUND
            ? trim((string) ($data['storage_location'] ?? ''))
            : null;

        $updates = [
            'location_id' => (int) $data['location_id'],
            'category_id' => (int) $data['category_id'],
            'type' => $type,
            'item_name' => trim($data['item_name']),
            'public_description' => trim($data['public_description']),
            'incident_date' => $data['incident_date'],
            'storage_location' => $storageLocation,
        ];

        if ($allowStatusUpdate && isset($data['status']) && in_array($data['status'], self::FILTERABLE_STATUSES, true)) {
            $updates['status'] = $data['status'];
        } elseif ($item->type !== $type && in_array($item->status, [LostFoundItem::STATUS_DICARI, LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS], true)) {
            $updates['status'] = $type === LostFoundItem::TYPE_FOUND
                ? LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS
                : LostFoundItem::STATUS_DICARI;
        }

        $previousPhotoPath = $item->item_photo_path;
        $newPhotoPath = null;

        if ($photo !== null) {
            $newPhotoPath = $this->storeItemPhoto($photo);
            $updates['item_photo_path'] = $newPhotoPath;
        }

        // Jika ganti foto gagal di DB, hapus foto baru agar tidak jadi file yatim.
        try {
            $item->update($updates);
        } catch (\Throwable $exception) {
            if ($newPhotoPath !== null && Storage::disk('public')->exists($newPhotoPath)) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath !== null && $previousPhotoPath !== null && Storage::disk('public')->exists($previousPhotoPath)) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return $item->refresh();
    }

    /** Buat kode barang bulanan unik berformat LNF-YYYYMM-XXX (lockForUpdate cegah duplikasi). */
    public function generateItemCode(): string
    {
        $prefix = 'LNF-'.now()->format('Ym').'-';

        $latestCode = LostFoundItem::query()
            ->where('item_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('item_code');

        $nextNumber = 1;

        if (is_string($latestCode) && str_starts_with($latestCode, $prefix)) {
            $numericSuffix = (int) Str::afterLast($latestCode, '-');
            $nextNumber = $numericSuffix + 1;
        }

        $candidate = $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        while (LostFoundItem::query()->where('item_code', $candidate)->exists()) {
            $nextNumber++;
            $candidate = $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /** Simpan foto barang ke disk public dengan nama acak UUID. */
    public function storeItemPhoto(UploadedFile $photo): string
    {
        $extension = strtolower($photo->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $photo->storeAs('lost-found/items', $filename, 'public');
    }

    /**
     * @param  Builder<LostFoundItem>  $query
     * @param  array{type?: string, status?: string, category_id?: int|string, q?: string}  $filters
     */
    private function applyCommonFilters(Builder $query, array $filters): void
    {
        $type = $filters['type'] ?? '';
        if (in_array($type, self::FILTERABLE_TYPES, true)) {
            $query->ofType($type);
        }

        $status = $filters['status'] ?? '';
        if (in_array($status, self::FILTERABLE_STATUSES, true)) {
            $query->withStatus($status);
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            // Escape wildcard agar '%' atau '_' di kotak cari diperlakukan sebagai teks biasa.
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('item_code', 'like', $likePattern)
                    ->orWhere('item_name', 'like', $likePattern)
                    ->orWhere('public_description', 'like', $likePattern)
                    ->orWhereHas('location', function (Builder $locationQuery) use ($likePattern): void {
                        $locationQuery
                            ->where('building_name', 'like', $likePattern)
                            ->orWhere('room_name', 'like', $likePattern);
                    })
                    ->orWhereHas('category', function (Builder $categoryQuery) use ($likePattern): void {
                        $categoryQuery->where('name', 'like', $likePattern);
                    });
            });
        }
    }
}
