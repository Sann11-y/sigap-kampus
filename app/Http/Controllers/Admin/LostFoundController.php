<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LostFound\StoreLostFoundItemRequest;
use App\Http\Requests\LostFound\UpdateLostFoundItemRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\LostFoundItem;
use App\Services\LostFoundService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Manajemen katalog Lost & Found sisi Admin Sarpras (diizinkan memperbarui status akhir barang). */
class LostFoundController extends Controller
{
    public function __construct(private readonly LostFoundService $lostFoundService) {}

    public function index(Request $request): View
    {
        $typeFilter = $request->string('type')->toString();
        $statusFilter = $request->string('status')->toString();
        $categoryId = $request->integer('category_id');
        $searchQuery = trim($request->string('q')->toString());

        if (! in_array($typeFilter, LostFoundService::FILTERABLE_TYPES, true)) {
            $typeFilter = '';
        }

        if (! in_array($statusFilter, LostFoundService::FILTERABLE_STATUSES, true)) {
            $statusFilter = '';
        }

        $items = $this->lostFoundService->paginateAdminCatalog([
            'type' => $typeFilter,
            'status' => $statusFilter,
            'category_id' => $categoryId,
            'q' => $searchQuery,
        ]);

        $categories = Category::query()
            ->active()
            ->ofType(Category::TYPE_BARANG)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.lost-found.index', [
            'items' => $items,
            'categories' => $categories,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'categoryId' => $categoryId,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function create(): View
    {
        return view('admin.lost-found.create', [
            'locations' => $this->activeLocations(),
            'categories' => $this->activeItemCategories(),
        ]);
    }

    public function store(StoreLostFoundItemRequest $request): RedirectResponse
    {
        $item = $this->lostFoundService->createItem(
            $request->user(),
            $request->safe()->only([
                'type',
                'location_id',
                'category_id',
                'item_name',
                'public_description',
                'incident_date',
                'storage_location',
            ]),
            $request->file('item_photo'),
        );

        return redirect()
            ->route('admin.lost-found.index')
            ->with('status', "Data barang {$item->item_code} berhasil ditambahkan ke katalog Lost & Found.");
    }

    public function edit(LostFoundItem $item): View
    {
        $locations = Location::query()
            ->where(function ($query) use ($item): void {
                $query->where('is_active', true)->orWhere('id', $item->location_id);
            })
            ->orderBy('building_name')
            ->orderBy('floor')
            ->orderBy('room_name')
            ->get(['id', 'building_name', 'floor', 'room_name']);

        $categories = Category::query()
            ->ofType(Category::TYPE_BARANG)
            ->where(function ($query) use ($item): void {
                $query->where('is_active', true)->orWhere('id', $item->category_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.lost-found.edit', [
            'item' => $item,
            'locations' => $locations,
            'categories' => $categories,
        ]);
    }

    public function update(UpdateLostFoundItemRequest $request, LostFoundItem $item): RedirectResponse
    {
        $this->lostFoundService->updateItem(
            $item,
            $request->safe()->only([
                'type',
                'location_id',
                'category_id',
                'item_name',
                'public_description',
                'incident_date',
                'storage_location',
                'status',
            ]),
            $request->file('item_photo'),
            allowStatusUpdate: true,
        );

        return redirect()
            ->route('admin.lost-found.index')
            ->with('status', "Data katalog barang {$item->item_code} berhasil diperbarui.");
    }

    /**
     * Daftar lokasi aktif untuk dropdown formulir barang.
     *
     * @return Collection<int, Location>
     */
    private function activeLocations()
    {
        return Location::query()
            ->active()
            ->orderBy('building_name')
            ->orderBy('floor')
            ->orderBy('room_name')
            ->get(['id', 'building_name', 'floor', 'room_name']);
    }

    /**
     * Daftar kategori barang aktif untuk dropdown formulir barang.
     *
     * @return Collection<int, Category>
     */
    private function activeItemCategories()
    {
        return Category::query()
            ->active()
            ->ofType(Category::TYPE_BARANG)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
