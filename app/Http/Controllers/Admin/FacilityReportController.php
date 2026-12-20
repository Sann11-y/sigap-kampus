<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewFacilityCompletionRequest;
use App\Http\Requests\Admin\VerifyFacilityReportRequest;
use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\Location;
use App\Models\User;
use App\Services\AdminFacilityReportService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Panel Admin Sarpras untuk verifikasi, penugasan teknisi, penolakan, konfirmasi selesai, & reopen tiket. */
class FacilityReportController extends Controller
{
    public function __construct(
        private readonly AdminFacilityReportService $reportService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('viewAnyAsAdmin', FacilityReport::class)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'separation_of_duties_admin_facility_list_forbidden',
                'facility_reports',
            );

            abort(403, 'Hanya Admin Sarpras yang berwenang mengakses panel manajemen laporan fasilitas.');
        }

        $statusFilter = $request->string('status')->toString();
        if (! in_array($statusFilter, AdminFacilityReportService::FILTERABLE_STATUSES, true)) {
            $statusFilter = '';
        }

        $priorityFilter = $request->string('priority')->toString();
        if (! in_array($priorityFilter, AdminFacilityReportService::FILTERABLE_PRIORITIES, true)) {
            $priorityFilter = '';
        }

        $locationId = $request->integer('location_id');
        $categoryId = $request->integer('category_id');
        $search = trim($request->string('q')->toString());

        return view('admin.fasilitas.index', [
            'reports' => $this->reportService->paginateForAdmin([
                'status' => $statusFilter,
                'priority' => $priorityFilter,
                'location_id' => $locationId > 0 ? $locationId : null,
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'q' => $search,
            ]),
            'metrics' => $this->reportService->getQueueMetrics(),
            'locations' => Location::query()
                ->orderBy('building_name')
                ->orderBy('floor')
                ->orderBy('room_name')
                ->get(['id', 'building_name', 'floor', 'room_name', 'is_active']),
            'categories' => Category::query()
                ->ofType(Category::TYPE_FASILITAS)
                ->orderBy('name')
                ->get(['id', 'name', 'is_active']),
            'filters' => [
                'status' => $statusFilter,
                'priority' => $priorityFilter,
                'location_id' => $locationId > 0 ? $locationId : null,
                'category_id' => $categoryId > 0 ? $categoryId : null,
                'q' => $search,
            ],
        ]);
    }

    public function show(Request $request, FacilityReport $report): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('viewAsAdmin', $report)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'separation_of_duties_admin_facility_detail_forbidden',
                'facility_reports',
                $report->id,
            );

            abort(403, 'Hanya Admin Sarpras yang berwenang meninjau detail laporan fasilitas ini.');
        }

        $report->load([
            'reporter:id,name,identity_number,email,reporter_type',
            'assignee:id,name,identity_number',
            'location:id,building_name,floor,room_name',
            'category:id,name',
        ]);

        $activeTechnicians = User::query()
            ->active()
            ->withRole(User::ROLE_PETUGAS)
            ->orderBy('name')
            ->get(['id', 'name', 'identity_number']);

        return view('admin.fasilitas.show', [
            'report' => $report,
            'technicians' => $activeTechnicians,
        ]);
    }

    public function verify(VerifyFacilityReportRequest $request, FacilityReport $report): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['decision'] === FacilityReport::STATUS_DITUGASKAN) {
            $updated = $this->reportService->assignReport(
                $report,
                $request->user(),
                (string) $validated['priority'],
                (int) $validated['assigned_to'],
                $validated['admin_note'] ?? null,
            );

            return redirect()
                ->route('admin.fasilitas.show', $updated)
                ->with('status', "Tiket {$updated->ticket_code} berhasil diverifikasi dan ditugaskan ke teknisi dengan prioritas {$updated->priorityLabel()}.");
        }

        $updated = $this->reportService->rejectReport(
            $report,
            $request->user(),
            (string) $validated['admin_note'],
        );

        return redirect()
            ->route('admin.fasilitas.show', $updated)
            ->with('status', "Tiket {$updated->ticket_code} telah ditolak beserta catatan alasan dan pelapor telah diberi notifikasi.");
    }

    public function reviewCompletion(ReviewFacilityCompletionRequest $request, FacilityReport $report): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['decision'] === FacilityReport::STATUS_SELESAI) {
            $updated = $this->reportService->confirmCompletion(
                $report,
                $request->user(),
                $validated['admin_note'] ?? null,
            );

            return redirect()
                ->route('admin.fasilitas.show', $updated)
                ->with('status', "Tiket {$updated->ticket_code} telah dikonfirmasi Selesai. Pelapor dan teknisi telah menerima notifikasi.");
        }

        $updated = $this->reportService->reopenReport(
            $report,
            $request->user(),
            (string) $validated['admin_note'],
        );

        return redirect()
            ->route('admin.fasilitas.show', $updated)
            ->with('status', "Tiket {$updated->ticket_code} dibuka ulang (reopen) dan dikembalikan ke teknisi untuk revisi.");
    }
}
