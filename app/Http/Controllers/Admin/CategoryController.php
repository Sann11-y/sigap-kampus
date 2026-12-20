<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\MasterDataService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** CRUD master kategori dengan soft deactivation (tanpa aksi DELETE fisik). */
class CategoryController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterDataService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $typeFilter = $request->string('type')->toString();
        if (! in_array($typeFilter, [Category::TYPE_FASILITAS, Category::TYPE_BARANG], true)) {
            $typeFilter = '';
        }

        $statusFilter = $request->string('status')->toString();
        if (! in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = '';
        }

        $search = trim($request->string('q')->toString());

        return view('admin.categories.index', [
            'categories' => $this->masterDataService->paginateCategories([
                'type' => $typeFilter,
                'status' => $statusFilter,
                'q' => $search,
            ]),
            'metrics' => [
                'total' => Category::query()->count(),
                'fasilitas' => Category::query()->ofType(Category::TYPE_FASILITAS)->count(),
                'barang' => Category::query()->ofType(Category::TYPE_BARANG)->count(),
                'inactive' => Category::query()->where('is_active', false)->count(),
            ],
            'filters' => [
                'type' => $typeFilter,
                'status' => $statusFilter,
                'q' => $search,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create', [
            'category' => new Category([
                'type' => Category::TYPE_FASILITAS,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $category = $this->masterDataService->createCategory($validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', $category->is_active);

        $updated = $this->masterDataService->updateCategory($category, $validated);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$updated->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, Category $category): RedirectResponse
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('toggleActive', $category)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'admin_category_toggle_forbidden',
                'categories',
                $category->id,
            );

            abort(403, 'Hanya Admin Sarpras yang berwenang mengubah status aktif master kategori.');
        }

        $updated = $this->masterDataService->toggleCategoryActive($category);
        $stateText = $updated->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (soft deactivation)';

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$updated->name} berhasil {$stateText}.");
    }
}
