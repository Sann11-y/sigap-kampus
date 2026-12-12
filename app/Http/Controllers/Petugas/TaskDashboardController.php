<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\FacilityReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TaskDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $tab = $request->string('tab')->toString() === 'selesai' ? 'selesai' : 'aktif';

        $assignedCount = FacilityReport::query()
            ->assignedTo($user->id)
            ->withStatus(FacilityReport::STATUS_DITUGASKAN)
            ->count();
        $inProgressCount = FacilityReport::query()
            ->assignedTo($user->id)
            ->withStatus(FacilityReport::STATUS_SEDANG_DIKERJAKAN)
            ->count();
        $waitingAdminCount = FacilityReport::query()
            ->assignedTo($user->id)
            ->withStatus(FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN)
            ->count();
        $completedCount = FacilityReport::query()
            ->assignedTo($user->id)
            ->withStatus(FacilityReport::STATUS_SELESAI)
            ->count();

        $tasksQuery = FacilityReport::query()
            ->assignedTo($user->id)
            ->with(['location:id,building_name,floor,room_name', 'category:id,name'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($tab === 'selesai') {
            $tasksQuery->withStatus(FacilityReport::STATUS_SELESAI);
        } else {
            $tasksQuery->whereIn('status', [
                FacilityReport::STATUS_DITUGASKAN,
                FacilityReport::STATUS_SEDANG_DIKERJAKAN,
                FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
            ]);
        }

        return view('petugas.tasks', [
            'user' => $user,
            'tab' => $tab,
            'metrics' => [
                'assigned' => $assignedCount,
                'in_progress' => $inProgressCount,
                'waiting_admin' => $waitingAdminCount,
                'completed' => $completedCount,
            ],
            'tasks' => $tasksQuery->limit(10)->get(),
        ]);
    }
}
