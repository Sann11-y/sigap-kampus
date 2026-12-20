<?php

namespace App\Policies;

use App\Models\FacilityReport;
use App\Models\User;

/** Batas kepemilikan laporan fasilitas per peran (Anti-IDOR & alur status ketat). */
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
        // Edit terkunci otomatis begitu tiket diverifikasi admin.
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

    public function viewTask(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isPetugas() && $facilityReport->assigned_to === $user->id;
    }

    public function startTask(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isPetugas()
            && $facilityReport->assigned_to === $user->id
            && $facilityReport->status === FacilityReport::STATUS_DITUGASKAN;
    }

    public function submitCompletion(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isPetugas()
            && $facilityReport->assigned_to === $user->id
            && $facilityReport->status === FacilityReport::STATUS_SEDANG_DIKERJAKAN;
    }

    public function viewAnyAsAdmin(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewAsAdmin(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isAdmin();
    }

    public function verifyAndAssign(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isAdmin()
            && $facilityReport->status === FacilityReport::STATUS_MENUNGGU_VERIFIKASI;
    }

    public function reviewCompletion(User $user, FacilityReport $facilityReport): bool
    {
        return $user->isAdmin()
            && $facilityReport->status === FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN;
    }

    public function delete(User $user, FacilityReport $facilityReport): bool
    {
        // Zero-DELETE: tiket tidak pernah dihapus fisik dari aplikasi.
        return false;
    }
}
