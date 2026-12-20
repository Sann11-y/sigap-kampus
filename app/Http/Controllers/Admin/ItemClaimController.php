<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyItemClaimRequest;
use App\Models\ItemClaim;
use App\Services\ItemClaimService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Panel verifikasi klaim khusus Admin Sarpras — satu-satunya peran yang mendekripsi bukti rahasia. */
class ItemClaimController extends Controller
{
    public function __construct(
        private readonly ItemClaimService $claimService,
        private readonly SecurityAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        if (! in_array($statusFilter, ItemClaimService::FILTERABLE_STATUSES, true)) {
            $statusFilter = '';
        }

        return view('admin.claims.index', [
            'claims' => $this->claimService->paginateAdminClaims(['status' => $statusFilter]),
            'metrics' => $this->claimService->getAdminClaimMetrics(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(Request $request, ItemClaim $claim): View
    {
        $user = $request->user();

        if (Gate::forUser($user)->denies('viewAsAdmin', $claim)) {
            $this->auditService->recordAccessDenied(
                $request,
                $user,
                'separation_of_duties_claim_decrypt_forbidden',
                'item_claims',
                $claim->id,
            );

            abort(403, 'Hanya Admin Sarpras yang berwenang mengakses dan mendekripsi bukti rahasia klaim.');
        }

        $claim->load([
            'item:id,item_code,item_name,type,status,public_description,incident_date,storage_location,item_photo_path,location_id,category_id',
            'item.location:id,building_name,floor,room_name',
            'item.category:id,name',
            'claimant:id,name,identity_number,email,reporter_type',
            'verifier:id,name',
        ]);

        return view('admin.claims.show', [
            'claim' => $claim,
            // Dekripsi terjadi otomatis di PHP via cast 'encrypted', bukan lewat fungsi SQL AES_DECRYPT().
            'decryptedSecretProof' => $claim->secret_proof_description,
        ]);
    }

    public function verify(VerifyItemClaimRequest $request, ItemClaim $claim): RedirectResponse
    {
        $validated = $request->safe()->only(['decision', 'admin_verification_note']);

        $updatedClaim = $this->claimService->verifyClaim(
            $request->user(),
            $claim,
            (string) $validated['decision'],
            $validated['admin_verification_note'] ?? null,
        );

        $message = $updatedClaim->status === ItemClaim::STATUS_DISETUJUI
            ? 'Klaim berhasil disetujui. Status barang otomatis diperbarui menjadi Sudah Dikembalikan dan pengklaim telah diberi notifikasi.'
            : 'Klaim telah ditolak beserta catatan alasan verifikasi dan pengklaim telah diberi notifikasi.';

        return redirect()
            ->route('admin.claims.show', $updatedClaim)
            ->with('status', $message);
    }
}
