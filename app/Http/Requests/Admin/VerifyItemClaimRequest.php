<?php

namespace App\Http\Requests\Admin;

use App\Models\ItemClaim;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Validasi keputusan verifikasi klaim barang (catatan wajib saat ditolak). */
class VerifyItemClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $claim = $this->route('claim');

        return $user !== null
            && $claim instanceof ItemClaim
            && Gate::forUser($user)->allows('verify', $claim);
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();
        $claim = $this->route('claim');

        $reason = 'admin_claim_verify_forbidden';
        if ($claim instanceof ItemClaim && $user !== null) {
            $reason = ! $user->isAdmin()
                ? 'separation_of_duties_claim_verify_forbidden: '.$user->role
                : 'item_claim_already_processed: '.$claim->status;
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'item_claims',
            $claim instanceof ItemClaim ? $claim->id : null,
        );

        abort(403, 'Hanya Admin Sarpras yang dapat memverifikasi klaim yang masih berstatus Menunggu Verifikasi.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([ItemClaim::STATUS_DISETUJUI, ItemClaim::STATUS_DITOLAK])],
            'admin_verification_note' => [
                Rule::when(
                    $this->input('decision') === ItemClaim::STATUS_DITOLAK,
                    ['required', 'string', 'min:10', 'max:1000'],
                    ['nullable', 'string', 'max:1000'],
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan verifikasi klaim wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi harus Disetujui atau Ditolak.',
            'admin_verification_note.required' => 'Alasan penolakan wajib diisi apabila klaim ditolak.',
            'admin_verification_note.min' => 'Alasan penolakan minimal 10 karakter.',
            'admin_verification_note.max' => 'Catatan verifikasi maksimal 1000 karakter.',
        ];
    }
}
