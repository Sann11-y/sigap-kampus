<?php

namespace App\Http\Controllers\Pelapor;

use App\Http\Controllers\Controller;
use App\Http\Requests\LostFound\StoreItemClaimRequest;
use App\Models\LostFoundItem;
use App\Services\ItemClaimService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Riwayat dan pengajuan klaim barang oleh Pelapor; bukti rahasia dienkripsi AES-256 via Model Cast. */
class ItemClaimController extends Controller
{
    public function __construct(private readonly ItemClaimService $claimService) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        if (! in_array($statusFilter, ItemClaimService::FILTERABLE_STATUSES, true)) {
            $statusFilter = '';
        }

        $claims = $this->claimService->paginateReporterClaims($request->user(), [
            'status' => $statusFilter,
        ]);

        return view('pelapor.claims.index', [
            'claims' => $claims,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(StoreItemClaimRequest $request, LostFoundItem $item): RedirectResponse
    {
        $this->claimService->submitClaim(
            $request->user(),
            $item,
            $request->string('secret_proof_description')->toString(),
            $request->file('ownership_proof_photo'),
        );

        return redirect()
            ->route('pelapor.claims.index')
            ->with('status', "Pengajuan klaim untuk barang {$item->item_code} telah dikirim dengan bukti rahasia terenkripsi AES-256 dan menunggu verifikasi Admin Sarpras.");
    }
}
