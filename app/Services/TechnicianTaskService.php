<?php

namespace App\Services;

use App\Models\FacilityReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Layanan tugas perbaikan sisi Petugas Sarpras (dibatasi ketat pada assigned_to milik sendiri). */
class TechnicianTaskService
{
    /**
     * Status tiket aktif yang muncul pada tab tugas aktif teknisi.
     *
     * @var array<int, string>
     */
    public const ACTIVE_STATUSES = [
        FacilityReport::STATUS_DITUGASKAN,
        FacilityReport::STATUS_SEDANG_DIKERJAKAN,
        FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
    ];

    /**
     * Nilai prioritas yang valid sebagai filter URL.
     *
     * @var array<int, string>
     */
    public const FILTERABLE_PRIORITIES = [
        FacilityReport::PRIORITY_DARURAT,
        FacilityReport::PRIORITY_TINGGI,
        FacilityReport::PRIORITY_SEDANG,
        FacilityReport::PRIORITY_RENDAH,
    ];

    /**
     * Hitung metrik ringkas tugas khusus teknisi yang sedang login.
     *
     * @return array{
     *     assigned: int,
     *     in_progress: int,
     *     waiting_admin: int,
     *     completed: int,
     *     total_active: int
     * }
     */
    public function getTechnicianMetrics(User $technician): array
    {
        $summary = FacilityReport::query()
            ->assignedTo($technician->id)
            ->selectRaw(<<<'SQL'
                COALESCE(SUM(CASE WHEN status = 'ditugaskan' THEN 1 ELSE 0 END), 0) AS assigned,
                COALESCE(SUM(CASE WHEN status = 'sedang_dikerjakan' THEN 1 ELSE 0 END), 0) AS in_progress,
                COALESCE(SUM(CASE WHEN status = 'menunggu_konfirmasi_admin' THEN 1 ELSE 0 END), 0) AS waiting_admin,
                COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS completed
            SQL)
            ->first();

        $assigned = (int) ($summary->assigned ?? 0);
        $inProgress = (int) ($summary->in_progress ?? 0);
        $waitingAdmin = (int) ($summary->waiting_admin ?? 0);
        $completed = (int) ($summary->completed ?? 0);

        return [
            'assigned' => $assigned,
            'in_progress' => $inProgress,
            'waiting_admin' => $waitingAdmin,
            'completed' => $completed,
            'total_active' => $assigned + $inProgress + $waitingAdmin,
        ];
    }

    /**
     * Paginasi daftar tugas teknisi dengan urutan prioritas darurat lebih dulu.
     *
     * @param  array{tab?: string, status?: string, priority?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, FacilityReport>
     */
    public function paginateTechnicianTasks(User $technician, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $tab = ($filters['tab'] ?? 'aktif') === 'selesai' ? 'selesai' : 'aktif';

        $query = FacilityReport::query()
            ->assignedTo($technician->id)
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
            ]);

        if ($tab === 'selesai') {
            $query
                ->withStatus(FacilityReport::STATUS_SELESAI)
                ->orderByDesc('completed_at')
                ->orderByDesc('updated_at')
                ->orderByDesc('id');
        } else {
            $status = $filters['status'] ?? '';
            if (in_array($status, self::ACTIVE_STATUSES, true)) {
                $query->withStatus($status);
            } else {
                $query->whereIn('status', self::ACTIVE_STATUSES);
            }

            $query
                ->orderByRaw(<<<'SQL'
                    CASE priority
                        WHEN 'darurat' THEN 1
                        WHEN 'tinggi' THEN 2
                        WHEN 'sedang' THEN 3
                        ELSE 4
                    END ASC
                SQL)
                ->orderByDesc('updated_at')
                ->orderByDesc('id');
        }

        $priority = $filters['priority'] ?? '';
        if (in_array($priority, self::FILTERABLE_PRIORITIES, true)) {
            $query->where('priority', $priority);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            // Escape wildcard agar '%' atau '_' di kotak cari diperlakukan sebagai teks biasa.
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('ticket_code', 'like', $likePattern)
                    ->orWhere('title', 'like', $likePattern)
                    ->orWhereHas('location', function (Builder $locationQuery) use ($likePattern): void {
                        $locationQuery
                            ->where('building_name', 'like', $likePattern)
                            ->orWhere('room_name', 'like', $likePattern);
                    })
                    ->orWhereHas('category', function (Builder $categoryQuery) use ($likePattern): void {
                        $categoryQuery->where('name', 'like', $likePattern);
                    });
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /** Ubah status tiket jadi sedang_dikerjakan dan kirim notifikasi ke pelapor. */
    public function startTask(FacilityReport $report, User $technician): FacilityReport
    {
        return DB::transaction(function () use ($report, $technician): FacilityReport {
            $report->update([
                'status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN,
            ]);

            Notification::query()->create([
                'user_id' => $report->reporter_id,
                'type' => Notification::TYPE_FASILITAS,
                'title' => 'Perbaikan Fasilitas Mulai Dikerjakan',
                'message' => "Teknisi {$technician->name} mulai mengerjakan tiket {$report->ticket_code} ({$report->title}).",
                'reference_code' => $report->ticket_code,
                'target_url' => route('pelapor.fasilitas.show', $report, false),
                'is_read' => false,
            ]);

            return $report->refresh();
        });
    }

    /** Simpan foto bukti After + catatan teknisi, ubah ke menunggu_konfirmasi_admin, & kabari pelapor + Admin aktif. */
    public function submitCompletion(
        FacilityReport $report,
        User $technician,
        UploadedFile $repairProof,
        string $technicianNote,
    ): FacilityReport {
        $newPhotoPath = $this->storeRepairProof($repairProof);
        $previousPhotoPath = $report->repair_proof_path;

        try {
            $updatedReport = DB::transaction(function () use ($report, $technician, $newPhotoPath, $technicianNote): FacilityReport {
                $report->update([
                    'repair_proof_path' => $newPhotoPath,
                    'technician_note' => trim($technicianNote),
                    'status' => FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
                ]);

                Notification::query()->create([
                    'user_id' => $report->reporter_id,
                    'type' => Notification::TYPE_FASILITAS,
                    'title' => 'Perbaikan Selesai Dikerjakan Teknisi',
                    'message' => "Tiket {$report->ticket_code} ({$report->title}) telah selesai dikerjakan oleh {$technician->name} dan sedang menunggu konfirmasi akhir Admin Sarpras.",
                    'reference_code' => $report->ticket_code,
                    'target_url' => route('pelapor.fasilitas.show', $report, false),
                    'is_read' => false,
                ]);

                $activeAdminIds = User::query()
                    ->active()
                    ->withRole(User::ROLE_ADMIN)
                    ->pluck('id');

                foreach ($activeAdminIds as $adminId) {
                    Notification::query()->create([
                        'user_id' => $adminId,
                        'type' => Notification::TYPE_FASILITAS,
                        'title' => 'Bukti Perbaikan Menunggu Konfirmasi',
                        'message' => "Teknisi {$technician->name} telah mengunggah bukti perbaikan untuk tiket {$report->ticket_code} ({$report->title}).",
                        'reference_code' => $report->ticket_code,
                        'target_url' => route('admin.fasilitas.show', $report, false),
                        'is_read' => false,
                    ]);
                }

                return $report->refresh();
            });
        } catch (\Throwable $exception) {
            // Rollback file bukti baru jika transaksi DB gagal agar tidak jadi file yatim.
            if (Storage::disk('public')->exists($newPhotoPath)) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        // Hapus bukti lama hanya setelah transaksi DB sukses (aman saat revisi/reopen).
        if ($previousPhotoPath !== null && $previousPhotoPath !== $newPhotoPath && Storage::disk('public')->exists($previousPhotoPath)) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return $updatedReport;
    }

    /** Simpan foto bukti perbaikan (After) ke disk public dengan nama acak UUID. */
    public function storeRepairProof(UploadedFile $photo): string
    {
        $extension = strtolower($photo->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $photo->storeAs('facility-reports/repair', $filename, 'public');
    }
}
