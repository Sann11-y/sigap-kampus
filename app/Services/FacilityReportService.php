<?php

namespace App\Services;

use App\Models\FacilityReport;
use App\Models\ItemClaim;
use App\Models\LostFoundItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FacilityReportService
{
    /**
     * Valid workflow statuses allowed as URL query filters.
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
     * Build dashboard summary counters scoped strictly to the reporter.
     *
     * @return array{
     *     total_reports: int,
     *     menunggu_verifikasi: int,
     *     dalam_proses: int,
     *     selesai: int,
     *     ditolak: int,
     *     perlu_rating: int,
     *     my_claims: int,
     *     my_lost_found: int
     * }
     */
    public function getReporterDashboardStats(User $reporter): array
    {
        $summary = FacilityReport::query()
            ->reportedBy($reporter->id)
            ->selectRaw(<<<'SQL'
                COUNT(*) AS total_reports,
                COALESCE(SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS menunggu_verifikasi,
                COALESCE(SUM(CASE WHEN status IN ('ditugaskan', 'sedang_dikerjakan', 'menunggu_konfirmasi_admin') THEN 1 ELSE 0 END), 0) AS dalam_proses,
                COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS selesai,
                COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) AS ditolak,
                COALESCE(SUM(CASE WHEN status = 'selesai' AND rating IS NULL THEN 1 ELSE 0 END), 0) AS perlu_rating
            SQL)
            ->first();

        return [
            'total_reports' => (int) ($summary->total_reports ?? 0),
            'menunggu_verifikasi' => (int) ($summary->menunggu_verifikasi ?? 0),
            'dalam_proses' => (int) ($summary->dalam_proses ?? 0),
            'selesai' => (int) ($summary->selesai ?? 0),
            'ditolak' => (int) ($summary->ditolak ?? 0),
            'perlu_rating' => (int) ($summary->perlu_rating ?? 0),
            'my_claims' => ItemClaim::query()->claimedBy($reporter->id)->count(),
            'my_lost_found' => LostFoundItem::query()->where('reporter_id', $reporter->id)->count(),
        ];
    }

    /**
     * Fetch the latest facility reports submitted by the given reporter.
     *
     * @return Collection<int, FacilityReport>
     */
    public function getRecentReporterReports(User $reporter, int $limit = 5): Collection
    {
        return FacilityReport::query()
            ->reportedBy($reporter->id)
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
                'assignee:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Paginate facility reports owned by the given reporter with safe filters.
     *
     * @param  array{status?: string, q?: string}  $filters
     * @return LengthAwarePaginator<int, FacilityReport>
     */
    public function paginateReporterReports(User $reporter, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = FacilityReport::query()
            ->reportedBy($reporter->id)
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
                'assignee:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $status = $filters['status'] ?? '';
        if (in_array($status, self::FILTERABLE_STATUSES, true)) {
            $query->withStatus($status);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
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

    /**
     * Create a new facility report owned by the reporter with server-enforced defaults.
     *
     * @param  array{location_id: int|string, category_id: int|string, title: string, description: string}  $data
     */
    public function createForReporter(User $reporter, array $data, ?UploadedFile $damagePhoto = null): FacilityReport
    {
        $photoPath = $damagePhoto !== null ? $this->storeDamagePhoto($damagePhoto) : null;

        try {
            return DB::transaction(function () use ($reporter, $data, $photoPath): FacilityReport {
                $report = FacilityReport::query()->create([
                    'ticket_code' => $this->generateTicketCode(),
                    'reporter_id' => $reporter->id,
                    'location_id' => (int) $data['location_id'],
                    'category_id' => (int) $data['category_id'],
                    'assigned_to' => null,
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'damage_photo_path' => $photoPath,
                    'repair_proof_path' => null,
                    'priority' => FacilityReport::PRIORITY_SEDANG,
                    'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
                ]);

                $activeAdminIds = User::query()
                    ->active()
                    ->withRole(User::ROLE_ADMIN)
                    ->pluck('id');

                foreach ($activeAdminIds as $adminId) {
                    Notification::query()->create([
                        'user_id' => $adminId,
                        'type' => Notification::TYPE_FASILITAS,
                        'title' => 'Laporan Fasilitas Baru Masuk',
                        'message' => "Laporan fasilitas baru {$report->ticket_code} ({$report->title}) dari {$reporter->name} menunggu verifikasi dan penugasan teknisi.",
                        'reference_code' => $report->ticket_code,
                        'target_url' => route('admin.fasilitas.show', $report, false),
                        'is_read' => false,
                    ]);
                }

                return $report;
            });
        } catch (\Throwable $exception) {
            if ($photoPath !== null && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /**
     * Update an editable reporter facility report (strictly whitelisted fields).
     *
     * @param  array{location_id: int|string, category_id: int|string, title: string, description: string}  $data
     */
    public function updateForReporter(FacilityReport $report, array $data, ?UploadedFile $damagePhoto = null): FacilityReport
    {
        $updates = [
            'location_id' => (int) $data['location_id'],
            'category_id' => (int) $data['category_id'],
            'title' => trim($data['title']),
            'description' => trim($data['description']),
        ];

        if ($damagePhoto !== null) {
            $newPhotoPath = $this->storeDamagePhoto($damagePhoto);
            $oldPhotoPath = $report->damage_photo_path;

            $updates['damage_photo_path'] = $newPhotoPath;

            if ($oldPhotoPath !== null && Storage::disk('public')->exists($oldPhotoPath)) {
                Storage::disk('public')->delete($oldPhotoPath);
            }
        }

        $report->update($updates);

        return $report->refresh();
    }

    /**
     * Persist reporter satisfaction rating (1-5) and optional review comment.
     */
    public function submitRating(FacilityReport $report, int $rating, ?string $comment = null): FacilityReport
    {
        $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        $report->update([
            'rating' => $rating,
            'rating_comment' => $cleanComment,
        ]);

        return $report->refresh();
    }

    /**
     * Generate a unique monthly sequential ticket code in format FAC-YYYYMM-XXX.
     */
    public function generateTicketCode(): string
    {
        $prefix = 'FAC-'.now()->format('Ym').'-';

        $latestCode = FacilityReport::query()
            ->where('ticket_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('ticket_code');

        $nextNumber = 1;

        if (is_string($latestCode) && str_starts_with($latestCode, $prefix)) {
            $numericSuffix = (int) Str::afterLast($latestCode, '-');
            $nextNumber = $numericSuffix + 1;
        }

        $candidate = $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        while (FacilityReport::query()->where('ticket_code', $candidate)->exists()) {
            $nextNumber++;
            $candidate = $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Store uploaded damage photo on the public disk with a randomized UUID filename.
     */
    public function storeDamagePhoto(UploadedFile $photo): string
    {
        $extension = strtolower($photo->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $photo->storeAs('facility-reports/damage', $filename, 'public');
    }
}
