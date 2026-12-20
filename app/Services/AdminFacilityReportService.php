<?php

namespace App\Services;

use App\Models\FacilityReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Layanan triase, penugasan, penolakan, konfirmasi selesai, dan reopen tiket untuk Admin Sarpras. */
class AdminFacilityReportService
{
    /**
     * Daftar status tiket yang diizinkan sebagai filter URL.
     *
     * @var array<int, string>
     */
    public const FILTERABLE_STATUSES = [
        FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
        FacilityReport::STATUS_DITUGASKAN,
        FacilityReport::STATUS_SEDANG_DIKERJAKAN,
        FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
        FacilityReport::STATUS_SELESAI,
        FacilityReport::STATUS_DITOLAK,
    ];

    /**
     * Daftar tingkat prioritas yang valid untuk triase & filter.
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
     * Hitung ringkasan antrean tiket Admin dalam satu kueri agregat.
     *
     * @return array{
     *     total: int,
     *     menunggu_verifikasi: int,
     *     ditugaskan: int,
     *     sedang_dikerjakan: int,
     *     menunggu_konfirmasi_admin: int,
     *     selesai: int,
     *     ditolak: int
     * }
     */
    public function getQueueMetrics(): array
    {
        $summary = FacilityReport::query()
            ->selectRaw(<<<'SQL'
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS menunggu_verifikasi,
                COALESCE(SUM(CASE WHEN status = 'ditugaskan' THEN 1 ELSE 0 END), 0) AS ditugaskan,
                COALESCE(SUM(CASE WHEN status = 'sedang_dikerjakan' THEN 1 ELSE 0 END), 0) AS sedang_dikerjakan,
                COALESCE(SUM(CASE WHEN status = 'menunggu_konfirmasi_admin' THEN 1 ELSE 0 END), 0) AS menunggu_konfirmasi_admin,
                COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS selesai,
                COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) AS ditolak
            SQL)
            ->first();

        return [
            'total' => (int) ($summary->total ?? 0),
            'menunggu_verifikasi' => (int) ($summary->menunggu_verifikasi ?? 0),
            'ditugaskan' => (int) ($summary->ditugaskan ?? 0),
            'sedang_dikerjakan' => (int) ($summary->sedang_dikerjakan ?? 0),
            'menunggu_konfirmasi_admin' => (int) ($summary->menunggu_konfirmasi_admin ?? 0),
            'selesai' => (int) ($summary->selesai ?? 0),
            'ditolak' => (int) ($summary->ditolak ?? 0),
        ];
    }

    /**
     * Paginasi daftar tiket Admin dengan filter berparameter & urutan prioritas kerja.
     *
     * @param  array{status?: string, priority?: string, location_id?: int|null, category_id?: int|null, q?: string}  $filters
     * @return LengthAwarePaginator<int, FacilityReport>
     */
    public function paginateForAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = FacilityReport::query()
            ->with([
                'reporter:id,name,identity_number,reporter_type',
                'assignee:id,name,identity_number',
                'location:id,building_name,floor,room_name',
                'category:id,name',
            ]);

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, self::FILTERABLE_STATUSES, true)) {
            $query->withStatus($status);
        }

        $priority = (string) ($filters['priority'] ?? '');
        if (in_array($priority, self::FILTERABLE_PRIORITIES, true)) {
            $query->where('priority', $priority);
        }

        $locationId = $filters['location_id'] ?? null;
        if (is_int($locationId) && $locationId > 0) {
            $query->where('location_id', $locationId);
        }

        $categoryId = $filters['category_id'] ?? null;
        if (is_int($categoryId) && $categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            // Escape wildcard agar input '%' atau '_' dicari sebagai karakter biasa.
            $likePattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery
                    ->where('ticket_code', 'like', $likePattern)
                    ->orWhere('title', 'like', $likePattern)
                    ->orWhereHas('reporter', function (Builder $reporterQuery) use ($likePattern): void {
                        $reporterQuery
                            ->where('name', 'like', $likePattern)
                            ->orWhere('identity_number', 'like', $likePattern);
                    })
                    ->orWhereHas('location', function (Builder $locationQuery) use ($likePattern): void {
                        $locationQuery
                            ->where('building_name', 'like', $likePattern)
                            ->orWhere('room_name', 'like', $likePattern);
                    });
            });
        }

        return $query
            ->orderByRaw(<<<'SQL'
                CASE
                    WHEN status = 'menunggu_verifikasi' THEN 1
                    WHEN status = 'menunggu_konfirmasi_admin' THEN 2
                    WHEN status = 'ditugaskan' THEN 3
                    WHEN status = 'sedang_dikerjakan' THEN 4
                    WHEN status = 'selesai' THEN 5
                    ELSE 6
                END ASC
            SQL)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Verifikasi tiket menunggu, tetapkan prioritas & teknisi, lalu kirim notifikasi ke kedua pihak. */
    public function assignReport(
        FacilityReport $report,
        User $admin,
        string $priority,
        int $technicianId,
        ?string $adminNote = null,
    ): FacilityReport {
        $technician = User::query()
            ->active()
            ->withRole(User::ROLE_PETUGAS)
            ->findOrFail($technicianId);

        $cleanNote = $adminNote !== null && trim($adminNote) !== '' ? trim($adminNote) : null;

        return DB::transaction(function () use ($report, $admin, $priority, $technician, $cleanNote): FacilityReport {
            $report->update([
                'priority' => $priority,
                'assigned_to' => $technician->id,
                'status' => FacilityReport::STATUS_DITUGASKAN,
                'admin_note' => $cleanNote,
            ]);

            Notification::query()->create([
                'user_id' => $technician->id,
                'type' => Notification::TYPE_FASILITAS,
                'title' => 'Penugasan Tiket Perbaikan Baru',
                'message' => "Admin {$admin->name} menugaskan tiket {$report->ticket_code} ({$report->title}) dengan prioritas {$report->priorityLabel()} kepada Anda.",
                'reference_code' => $report->ticket_code,
                'target_url' => route('petugas.tasks.show', $report, false),
                'is_read' => false,
            ]);

            Notification::query()->create([
                'user_id' => $report->reporter_id,
                'type' => Notification::TYPE_FASILITAS,
                'title' => 'Laporan Fasilitas Diverifikasi & Ditugaskan',
                'message' => "Tiket {$report->ticket_code} ({$report->title}) telah diverifikasi dengan prioritas {$report->priorityLabel()} dan ditugaskan ke teknisi {$technician->name}.",
                'reference_code' => $report->ticket_code,
                'target_url' => route('pelapor.fasilitas.show', $report, false),
                'is_read' => false,
            ]);

            return $report->refresh();
        });
    }

    /** Tolak tiket dengan alasan wajib admin dan kabari pelapor. */
    public function rejectReport(FacilityReport $report, User $admin, string $adminNote): FacilityReport
    {
        $cleanNote = trim($adminNote);

        return DB::transaction(function () use ($report, $admin, $cleanNote): FacilityReport {
            $report->update([
                'status' => FacilityReport::STATUS_DITOLAK,
                'assigned_to' => null,
                'admin_note' => $cleanNote,
            ]);

            Notification::query()->create([
                'user_id' => $report->reporter_id,
                'type' => Notification::TYPE_FASILITAS,
                'title' => 'Laporan Fasilitas Ditolak',
                'message' => "Tiket {$report->ticket_code} ({$report->title}) ditolak oleh {$admin->name}. Alasan: {$cleanNote}",
                'reference_code' => $report->ticket_code,
                'target_url' => route('pelapor.fasilitas.show', $report, false),
                'is_read' => false,
            ]);

            return $report->refresh();
        });
    }

    /** Konfirmasi bukti teknisi, tandai selesai, lalu beri notifikasi pelapor & teknisi. */
    public function confirmCompletion(FacilityReport $report, User $admin, ?string $adminNote = null): FacilityReport
    {
        $cleanNote = $adminNote !== null && trim($adminNote) !== '' ? trim($adminNote) : $report->admin_note;

        return DB::transaction(function () use ($report, $admin, $cleanNote): FacilityReport {
            $report->update([
                'status' => FacilityReport::STATUS_SELESAI,
                'completed_at' => now(),
                'admin_note' => $cleanNote,
            ]);

            Notification::query()->create([
                'user_id' => $report->reporter_id,
                'type' => Notification::TYPE_FASILITAS,
                'title' => 'Perbaikan Fasilitas Selesai',
                'message' => "Tiket {$report->ticket_code} ({$report->title}) telah dikonfirmasi selesai oleh {$admin->name}. Silakan berikan penilaian layanan (1-5 bintang).",
                'reference_code' => $report->ticket_code,
                'target_url' => route('pelapor.fasilitas.show', $report, false),
                'is_read' => false,
            ]);

            if ($report->assigned_to !== null) {
                Notification::query()->create([
                    'user_id' => $report->assigned_to,
                    'type' => Notification::TYPE_FASILITAS,
                    'title' => 'Bukti Perbaikan Dikonfirmasi Selesai',
                    'message' => "Hasil perbaikan Anda pada tiket {$report->ticket_code} ({$report->title}) telah dikonfirmasi selesai oleh {$admin->name}.",
                    'reference_code' => $report->ticket_code,
                    'target_url' => route('petugas.tasks.show', $report, false),
                    'is_read' => false,
                ]);
            }

            return $report->refresh();
        });
    }

    /** Buka ulang tiket ke teknisi jika bukti atau hasil perbaikan belum memadai. */
    public function reopenReport(FacilityReport $report, User $admin, string $adminNote): FacilityReport
    {
        $cleanNote = trim($adminNote);

        return DB::transaction(function () use ($report, $admin, $cleanNote): FacilityReport {
            $report->update([
                'status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN,
                'completed_at' => null,
                'admin_note' => $cleanNote,
            ]);

            if ($report->assigned_to !== null) {
                Notification::query()->create([
                    'user_id' => $report->assigned_to,
                    'type' => Notification::TYPE_FASILITAS,
                    'title' => 'Perbaikan Perlu Revisi (Reopen)',
                    'message' => "Admin {$admin->name} membuka kembali tiket {$report->ticket_code} ({$report->title}). Catatan revisi: {$cleanNote}",
                    'reference_code' => $report->ticket_code,
                    'target_url' => route('petugas.tasks.show', $report, false),
                    'is_read' => false,
                ]);
            }

            Notification::query()->create([
                'user_id' => $report->reporter_id,
                'type' => Notification::TYPE_FASILITAS,
                'title' => 'Perbaikan Dilanjutkan untuk Penyempurnaan',
                'message' => "Tiket {$report->ticket_code} ({$report->title}) dikembalikan ke teknisi oleh {$admin->name} untuk penyempurnaan perbaikan.",
                'reference_code' => $report->ticket_code,
                'target_url' => route('pelapor.fasilitas.show', $report, false),
                'is_read' => false,
            ]);

            return $report->refresh();
        });
    }
}
