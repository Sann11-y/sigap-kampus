<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Models\Location;
use App\Services\MasterDataService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** CRUD master lokasi dengan soft deactivation (tanpa aksi DELETE fisik). */
class LocationController extends Controller
{
    public function __construct(
        private readonly MasterDataService $masterDataService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        if (! in_array($statusFilter, ['active', 'inactive'], true)) {
            $statusFilter = '';
        }

        $search = trim($request->string('q')->toString());

        return view('admin.locations.index', [
            'locations' => $this->masterDataService->paginateLocations([
                'status' => $statusFilter,
                'q' => $search,
            ]),
            'metrics' => [
                'total' => Location::query()->count(),
                'active' => Location::query()->active()->count(),
                'inactive' => Location::query()->where('is_active', false)->count(),
            ],
            'filters' => [
                'status' => $statusFilter,
                'q' => $search,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.locations.create', [
            'location' => new Location(['is_active' => true]),
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $location = $this->masterDataService->createLocation($validated);

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Lokasi {$location->building_name} - {$location->room_name} berhasil ditambahkan.");
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.edit', [
            'location' => $location,
        ]);
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', $location->is_active);

        $updated = $this->masterDataService->updateLocation($location, $validated);

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Lokasi {$updated->building_name} - {$updated->room_name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, Location $location): RedirectResponse
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('toggleActive', $location)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'admin_location_toggle_forbidden',
                'locations',
                $location->id,
            );

            abort(403, 'Hanya Admin Sarpras yang berwenang mengubah status aktif master lokasi.');
        }

        $updated = $this->masterDataService->toggleLocationActive($location);
        $stateText = $updated->is_active ? 'diaktifkan kembali' : 'dinonaktifkan (soft deactivation)';

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Lokasi {$updated->building_name} - {$updated->room_name} berhasil {$stateText}.");
    }
}
