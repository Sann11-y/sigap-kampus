<?php

namespace App\Http\Controllers\Pelapor;

use App\Http\Controllers\Controller;
use App\Http\Requests\LostFound\StoreLostFoundItemRequest;
use App\Http\Requests\LostFound\UpdateLostFoundItemRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\LostFoundItem;
use App\Services\LostFoundService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pengelolaan postingan barang hilang/temuan milik Pelapor (tanpa ubah status akhir admin). */
class LostFoundController extends Controller
{
    public function __construct(
        private readonly LostFoundService $lostFoundService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $typeFilter = $request->string('type')->toString();
        $statusFilter = $request->string('status')->toString();
        $searchQuery = trim($request->string('q')->toString());

        if (! in_array($typeFilter, LostFoundService::FILTERABLE_TYPES, true)) {
            $typeFilter = '';
        }

        if (! in_array($statusFilter, LostFoundService::FILTERABLE_STATUSES, true)) {
            $statusFilter = '';
        }

        $items = $this->lostFoundService->paginateReporterItems($request->user(), [
            'type' => $typeFilter,
            'status' => $statusFilter,
            'q' => $searchQuery,
        ]);

        return view('pelapor.lost-found.index', [
            'items' => $items,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function create(): View
    {
        return view('pelapor.lost-found.create', [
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
            ->route('lost-found.show', $item)
            ->with('status', "Informasi barang berhasil dipublikasikan dengan kode {$item->item_code}.");
    }

    public function edit(Request $request, LostFoundItem $item): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('update', $item)) {
            $reason = $item->reporter_id !== $user->id
                ? 'idor_lost_found_edit_forbidden'
                : 'lost_found_already_returned_not_editable';

            $this->auditService->recordAccessDenied(
                $request,
                $user,
                $reason,
                'lost_found_items',
                $item->id,
            );

            abort(403, 'Anda hanya dapat menyunting postingan barang milik sendiri yang belum dikembalikan.');
        }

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

        return view('pelapor.lost-found.edit', [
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
            ]),
            $request->file('item_photo'),
            // Pelapor dilarang memanipulasi status verifikasi/pengembalian barang.
            allowStatusUpdate: false,
        );

        return redirect()
            ->route('lost-found.show', $item)
            ->with('status', "Perubahan pada data barang {$item->item_code} berhasil disimpan.");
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
