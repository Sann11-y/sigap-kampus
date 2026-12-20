<?php

namespace App\Http\Controllers\Pelapor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelapor\StoreFacilityReportRatingRequest;
use App\Http\Requests\Pelapor\StoreFacilityReportRequest;
use App\Http\Requests\Pelapor\UpdateFacilityReportRequest;
use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\Location;
use App\Services\FacilityReportService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Alur pelaporan fasilitas sisi Pelapor: buat, lihat, edit sebelum diverifikasi, & rating akhir. */
class FacilityReportController extends Controller
{
    public function __construct(
        private readonly FacilityReportService $reportService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->string('status')->toString();
        $searchQuery = trim($request->string('q')->toString());

        if (! in_array($statusFilter, FacilityReportService::FILTERABLE_STATUSES, true)) {
            $statusFilter = '';
        }

        $reports = $this->reportService->paginateReporterReports($user, [
            'status' => $statusFilter,
            'q' => $searchQuery,
        ]);

        return view('pelapor.fasilitas.index', [
            'reports' => $reports,
            'statusFilter' => $statusFilter,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function create(): View
    {
        $locations = Location::query()
            ->active()
            ->orderBy('building_name')
            ->orderBy('floor')
            ->orderBy('room_name')
            ->get(['id', 'building_name', 'floor', 'room_name']);

        $categories = Category::query()
            ->active()
            ->ofType(Category::TYPE_FASILITAS)
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return view('pelapor.fasilitas.create', [
            'locations' => $locations,
            'categories' => $categories,
        ]);
    }

    public function store(StoreFacilityReportRequest $request): RedirectResponse
    {
        // Sengaja gunakan safe()->only(...) agar field sensitif seperti priority tidak bisa disusupkan pelapor.
        $report = $this->reportService->createForReporter(
            $request->user(),
            $request->safe()->only(['location_id', 'category_id', 'title', 'description']),
            $request->file('damage_photo'),
        );

        return redirect()
            ->route('pelapor.fasilitas.show', $report)
            ->with('status', "Laporan fasilitas berhasil dikirim dengan nomor tiket {$report->ticket_code}.");
    }

    public function show(Request $request, FacilityReport $report): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('view', $report)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'idor_facility_report_view_forbidden',
                'facility_reports',
                $report->id,
            );

            abort(403, 'Anda tidak memiliki izin untuk melihat detail laporan fasilitas ini.');
        }

        $report->load([
            'location:id,building_name,floor,room_name',
            'category:id,name',
            'assignee:id,name',
        ]);

        return view('pelapor.fasilitas.show', [
            'report' => $report,
        ]);
    }

    public function edit(Request $request, FacilityReport $report): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('update', $report)) {
            $reason = $report->reporter_id !== $user->id
                ? 'idor_facility_report_edit_forbidden'
                : 'facility_report_status_not_editable: '.$report->status;

            $this->auditService->recordAccessDenied(
                $request,
                $user,
                $reason,
                'facility_reports',
                $report->id,
            );

            abort(403, 'Anda hanya dapat menyunting laporan milik sendiri yang masih berstatus Menunggu Verifikasi.');
        }

        // Sertakan lokasi/kategori lama meski sudah dinonaktifkan agar dropdown edit tetap menampilkan nilai asal.
        $locations = Location::query()
            ->where(function ($query) use ($report): void {
                $query->where('is_active', true)->orWhere('id', $report->location_id);
            })
            ->orderBy('building_name')
            ->orderBy('floor')
            ->orderBy('room_name')
            ->get(['id', 'building_name', 'floor', 'room_name']);

        $categories = Category::query()
            ->ofType(Category::TYPE_FASILITAS)
            ->where(function ($query) use ($report): void {
                $query->where('is_active', true)->orWhere('id', $report->category_id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return view('pelapor.fasilitas.edit', [
            'report' => $report,
            'locations' => $locations,
            'categories' => $categories,
        ]);
    }

    public function update(UpdateFacilityReportRequest $request, FacilityReport $report): RedirectResponse
    {
        $this->reportService->updateForReporter(
            $report,
            $request->safe()->only(['location_id', 'category_id', 'title', 'description']),
            $request->file('damage_photo'),
        );

        return redirect()
            ->route('pelapor.fasilitas.show', $report)
            ->with('status', "Perubahan pada laporan {$report->ticket_code} berhasil disimpan.");
    }

    public function storeRating(StoreFacilityReportRatingRequest $request, FacilityReport $report): RedirectResponse
    {
        $validated = $request->safe()->only(['rating', 'rating_comment']);

        $this->reportService->submitRating(
            $report,
            (int) $validated['rating'],
            $validated['rating_comment'] ?? null,
        );

        return redirect()
            ->route('pelapor.fasilitas.show', $report)
            ->with('status', 'Terima kasih, penilaian Anda terhadap penanganan fasilitas telah tersimpan.');
    }
}
