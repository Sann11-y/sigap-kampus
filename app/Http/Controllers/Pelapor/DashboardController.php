<?php

namespace App\Http\Controllers\Pelapor;

use App\Http\Controllers\Controller;
use App\Models\FacilityReport;
use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $totalReports = FacilityReport::query()->reportedBy($user->id)->count();
        $activeReports = FacilityReport::query()
            ->reportedBy($user->id)
            ->whereNotIn('status', [FacilityReport::STATUS_SELESAI, FacilityReport::STATUS_DITOLAK])
            ->count();
        $completedReports = FacilityReport::query()
            ->reportedBy($user->id)
            ->withStatus(FacilityReport::STATUS_SELESAI)
            ->count();
        $myClaimsCount = ItemClaim::query()->claimedBy($user->id)->count();
        $myLostFoundCount = LostFoundItem::query()->where('reporter_id', $user->id)->count();

        $recentReports = FacilityReport::query()
            ->reportedBy($user->id)
            ->with(['location:id,building_name,floor,room_name', 'category:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('pelapor.dashboard', [
            'user' => $user,
            'metrics' => [
                'total_reports' => $totalReports,
                'active_reports' => $activeReports,
                'completed_reports' => $completedReports,
                'my_claims' => $myClaimsCount,
                'my_lost_found' => $myLostFoundCount,
            ],
            'recentReports' => $recentReports,
        ]);
    }
}
