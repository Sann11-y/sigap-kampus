<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Petugas\CompleteTaskRequest;
use App\Http\Requests\Petugas\StartTaskRequest;
use App\Models\FacilityReport;
use App\Services\SecurityAuditService;
use App\Services\TechnicianTaskService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Ruang kerja teknisi: hanya menampilkan dan memproses tiket yang ditugaskan kepadanya. */
class TaskController extends Controller
{
    public function __construct(
        private readonly TechnicianTaskService $taskService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->string('tab')->toString() === 'selesai' ? 'selesai' : 'aktif';
        $statusFilter = $request->string('status')->toString();
        $priorityFilter = $request->string('priority')->toString();
        $searchQuery = trim($request->string('q')->toString());

        if ($tab === 'selesai' || ! in_array($statusFilter, TechnicianTaskService::ACTIVE_STATUSES, true)) {
            $statusFilter = '';
        }

        if (! in_array($priorityFilter, TechnicianTaskService::FILTERABLE_PRIORITIES, true)) {
            $priorityFilter = '';
        }

        $metrics = $this->taskService->getTechnicianMetrics($user);
        $tasks = $this->taskService->paginateTechnicianTasks($user, [
            'tab' => $tab,
            'status' => $statusFilter,
            'priority' => $priorityFilter,
            'q' => $searchQuery,
        ]);

        return view('petugas.tasks.index', [
            'user' => $user,
            'tab' => $tab,
            'statusFilter' => $statusFilter,
            'priorityFilter' => $priorityFilter,
            'searchQuery' => $searchQuery,
            'metrics' => $metrics,
            'tasks' => $tasks,
        ]);
    }

    public function show(Request $request, FacilityReport $report): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('viewTask', $report)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'idor_petugas_task_view_forbidden',
                'facility_reports',
                $report->id,
            );

            abort(403, 'Anda tidak memiliki izin untuk mengakses tiket tugas ini.');
        }

        $report->load([
            'location:id,building_name,floor,room_name',
            'category:id,name',
            'reporter:id,name,reporter_type',
        ]);

        return view('petugas.tasks.show', [
            'report' => $report,
        ]);
    }

    public function start(StartTaskRequest $request, FacilityReport $report): RedirectResponse
    {
        $this->taskService->startTask($report, $request->user());

        return redirect()
            ->route('petugas.tasks.show', $report)
            ->with('status', "Status tiket {$report->ticket_code} diubah menjadi Sedang Dikerjakan. Pelapor telah diberi notifikasi.");
    }

    public function complete(CompleteTaskRequest $request, FacilityReport $report): RedirectResponse
    {
        $this->taskService->submitCompletion(
            $report,
            $request->user(),
            $request->file('repair_proof'),
            $request->string('technician_note')->toString(),
        );

        return redirect()
            ->route('petugas.tasks.show', $report)
            ->with('status', "Bukti perbaikan tiket {$report->ticket_code} berhasil dikirim dan menunggu konfirmasi Admin Sarpras. Pelapor telah diberi notifikasi.");
    }
}
