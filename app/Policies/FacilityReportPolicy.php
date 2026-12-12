<?php

namespace App\Policies;

use App\Models\FacilityReport;
use App\Models\User;

class FacilityReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPelapor();
    }

    public function view(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isPelapor() && $facilityReport->reporter_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isPelapor();
    }

    public function update(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isPelapor()
            && $facilityReport->reporter_id === $user->id
            && $facilityReport->status === FacilityReport::STATUS_MENUNGGU_VERIFIKASI;
    }

    public function rate(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isPelapor()
            && $facilityReport->reporter_id === $user->id
            && $facilityReport->status === FacilityReport::STATUS_SELESAI
            && $facilityReport->rating === null;
    }

    public function delete(User $user, FacilityReport $facilityReport): bool
    {
        return false;
    }
}
