<?php

namespace App\Http\Requests\Superadmin;

use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Otorisasi toggle aktif/nonaktif akun; cegah Superadmin menonaktifkan dirinya sendiri. */
class ToggleUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $actor !== null
            && $target instanceof User
            && Gate::forUser($actor)->allows('changePrivilegeOrStatus', $target);
    }

    protected function failedAuthorization(): void
    {
        $actor = $this->user();
        $target = $this->route('user');

        $isSelf = $actor !== null && $target instanceof User && $actor->id === $target->id;

        $this->container->make(SecurityAuditService::class)->recordAccessDenied(
            $this,
            $actor,
            $isSelf ? 'superadmin_self_deactivation_forbidden' : 'superadmin_user_toggle_forbidden',
            'users',
            $target instanceof User ? $target->id : null,
        );

        abort(
            403,
            $isSelf
                ? 'Superadmin tidak diperbolehkan menonaktifkan akunnya sendiri.'
                : 'Hanya Superadmin yang berwenang mengubah status aktif akun pengguna.',
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }
}
