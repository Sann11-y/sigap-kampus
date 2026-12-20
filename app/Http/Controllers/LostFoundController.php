<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Services\LostFoundService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Katalog publik Lost & Found tanpa mengekspos identitas, email, atau nomor HP pelapor. */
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

        $items = $this->lostFoundService->paginatePublicCatalog([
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

        return view('lost-found.index', [
            'items' => $items,
            'categories' => $categories,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
            'categoryId' => $categoryId,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function show(Request $request, int $item): View
    {
        $publicItem = $this->lostFoundService->loadPublicItem($item);

        abort_if($publicItem === null, 404);

        $user = $request->user();
        $hasPendingClaim = false;
        $isItemReporter = false;
        $canEditAsReporter = false;

        if ($user !== null && $user->isPelapor()) {
            $hasPendingClaim = ItemClaim::query()
                ->where('item_id', $publicItem->id)
                ->claimedBy($user->id)
                ->withStatus(ItemClaim::STATUS_MENUNGGU_VERIFIKASI)
                ->exists();

            // Dipakai blade untuk menyembunyikan tombol klaim bagi pelapor pemilik postingan sendiri.
            $isItemReporter = LostFoundItem::query()
                ->whereKey($publicItem->id)
                ->where('reporter_id', $user->id)
                ->exists();

            $canEditAsReporter = $publicItem->isEditableByReporter() && $isItemReporter;
        }

        return view('lost-found.show', [
            'item' => $publicItem,
            'hasPendingClaim' => $hasPendingClaim,
            'isItemReporter' => $isItemReporter,
            'canEditAsReporter' => $canEditAsReporter,
        ]);
    }
}
