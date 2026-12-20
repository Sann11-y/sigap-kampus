<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Location;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Dasbor Admin Sarpras: agregat operasional dari view SQL v_rekap_statistik_sigap. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stats = DB::table('v_rekap_statistik_sigap')->first();
        $activeLocationsCount = Location::query()->active()->count();
        $activeFacilityCategoriesCount = Category::query()->active()->ofType(Category::TYPE_FASILITAS)->count();
        $activeItemCategoriesCount = Category::query()->active()->ofType(Category::TYPE_BARANG)->count();

        return view('admin.dashboard', [
            'user' => $request->user(),
            'stats' => $stats,
            'masterMetrics' => [
                'active_locations' => $activeLocationsCount,
                'active_facility_categories' => $activeFacilityCategoriesCount,
                'active_item_categories' => $activeItemCategoriesCount,
            ],
        ]);
    }
}
