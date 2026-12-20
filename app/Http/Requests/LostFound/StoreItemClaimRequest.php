<?php

namespace App\Http\Requests\LostFound;

use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/** Validasi pengajuan klaim barang: anti self-claim & anti klaim ganda yang masih menunggu. */
class StoreItemClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $item = $this->route('item');

        return $user !== null
            && $item instanceof LostFoundItem
            && Gate::forUser($user)->allows('create', [ItemClaim::class, $item]);
    }

    protected function failedAuthorization(): void
    {
        $user = $this->user();
        $item = $this->route('item');

        $reason = 'item_claim_create_forbidden';
        $message = 'Klaim hanya dapat diajukan oleh Pelapor pada barang temuan yang masih tersedia untuk diklaim.';

        if ($item instanceof LostFoundItem && $user !== null) {
            if (! $user->isPelapor()) {
                $reason = 'item_claim_role_forbidden: '.$user->role;
            } elseif (! $item->isClaimable()) {
                $reason = 'item_not_claimable: '.$item->type.'/'.$item->status;
            } elseif ($item->reporter_id === $user->id) {
                $reason = 'item_claim_own_item_forbidden';
                $message = 'Anda tidak dapat mengajukan klaim atas barang temuan yang Anda laporkan sendiri.';
            }
        }

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $user,
            $reason,
            'lost_found_items',
            $item instanceof LostFoundItem ? $item->id : null,
        );

        abort(403, $message);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'secret_proof_description' => ['required', 'string', 'min:15', 'max:2000'],
            'ownership_proof_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Cegah pengklaim mengirim klaim ganda saat masih ada klaim menunggu pada barang yang sama.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = $this->user();
                $item = $this->route('item');

                if ($user === null || ! $item instanceof LostFoundItem) {
                    return;
                }

                $hasPendingClaim = ItemClaim::query()
                    ->where('item_id', $item->id)
                    ->claimedBy($user->id)
                    ->withStatus(ItemClaim::STATUS_MENUNGGU_VERIFIKASI)
                    ->exists();

                if ($hasPendingClaim) {
                    $validator->errors()->add(
                        'secret_proof_description',
                        'Anda sudah memiliki pengajuan klaim yang sedang menunggu verifikasi untuk barang ini.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'secret_proof_description.required' => 'Deskripsi bukti kepemilikan rahasia wajib diisi.',
            'secret_proof_description.min' => 'Deskripsi bukti rahasia minimal 15 karakter agar Admin dapat memverifikasi secara akurat.',
            'secret_proof_description.max' => 'Deskripsi bukti rahasia maksimal 2000 karakter.',
            'ownership_proof_photo.image' => 'Berkas foto bukti kepemilikan harus berupa gambar.',
            'ownership_proof_photo.mimes' => 'Format foto bukti kepemilikan harus JPG, JPEG, PNG, atau WEBP.',
            'ownership_proof_photo.max' => 'Ukuran foto bukti kepemilikan maksimal 2 MB.',
        ];
    }
}
