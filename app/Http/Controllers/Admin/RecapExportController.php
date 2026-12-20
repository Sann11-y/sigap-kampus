<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacilityReport;
use App\Services\CsvRecapExportService;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ekspor rekap laporan fasilitas sebagai CSV streaming (aman dari formula injection). */
class RecapExportController extends Controller
{
    public function __construct(
        private readonly CsvRecapExportService $exportService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('viewAnyAsAdmin', FacilityReport::class)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'separation_of_duties_csv_export_forbidden',
                'facility_reports',
            );

            abort(403, 'Hanya Admin Sarpras yang berwenang mengekspor rekap laporan fasilitas.');
        }

        return $this->exportService->streamFacilityRecap([
            'status' => $request->string('status')->toString(),
            'priority' => $request->string('priority')->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
        ]);
    }
}
