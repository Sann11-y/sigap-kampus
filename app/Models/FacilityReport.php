<?php

namespace App\Models;

use Database\Factories\FacilityReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'ticket_code',
    'reporter_id',
    'location_id',
    'category_id',
    'assigned_to',
    'title',
    'description',
    'damage_photo_path',
    'repair_proof_path',
    'priority',
    'status',
    'admin_note',
    'technician_note',
    'rating',
    'rating_comment',
    'completed_at',
])]
class FacilityReport extends Model
{
    /** @use HasFactory<FacilityReportFactory> */
    use HasFactory;

    public const PRIORITY_RENDAH = 'rendah';

    public const PRIORITY_SEDANG = 'sedang';

    public const PRIORITY_TINGGI = 'tinggi';

    public const PRIORITY_DARURAT = 'darurat';

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';

    public const STATUS_DITUGASKAN = 'ditugaskan';

    public const STATUS_SEDANG_DIKERJAKAN = 'sedang_dikerjakan';

    public const STATUS_MENUNGGU_KONFIRMASI_ADMIN = 'menunggu_konfirmasi_admin';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DITOLAK = 'ditolak';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * User who submitted this facility report.
     *
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Technician assigned to repair this facility report.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Campus location of the reported facility issue.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * Facility category of this report.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Scope query to a specific workflow status.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function withStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope query to reports assigned to a given technician.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function assignedTo(Builder $query, int $userId): Builder
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * Scope query to reports submitted by a given reporter.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function reportedBy(Builder $query, int $userId): Builder
    {
        return $query->where('reporter_id', $userId);
    }

    public function isEditableByReporter(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_VERIFIKASI;
    }

    public function canBeRatedByReporter(): bool
    {
        return $this->status === self::STATUS_SELESAI && $this->rating === null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
            self::STATUS_DITUGASKAN => 'Ditugaskan',
            self::STATUS_SEDANG_DIKERJAKAN => 'Sedang Dikerjakan',
            self::STATUS_MENUNGGU_KONFIRMASI_ADMIN => 'Menunggu Konfirmasi Admin',
            self::STATUS_SELESAI => 'Selesai',
            self::STATUS_DITOLAK => 'Ditolak',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_SELESAI => 'bg-sigap-success-soft text-sigap-on-success-soft',
            self::STATUS_DITOLAK => 'bg-sigap-error-soft text-sigap-on-error-soft',
            self::STATUS_DITUGASKAN => 'bg-sigap-info-soft text-sigap-on-info-soft',
            default => 'bg-sigap-warning-soft text-sigap-on-warning-soft',
        };
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            self::PRIORITY_RENDAH => 'Rendah',
            self::PRIORITY_SEDANG => 'Sedang',
            self::PRIORITY_TINGGI => 'Tinggi',
            self::PRIORITY_DARURAT => 'Darurat',
            default => ucfirst((string) $this->priority),
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            self::PRIORITY_DARURAT => 'bg-sigap-error-soft text-sigap-on-error-soft',
            self::PRIORITY_TINGGI, self::PRIORITY_SEDANG => 'bg-sigap-warning-soft text-sigap-on-warning-soft',
            default => 'bg-sigap-muted text-sigap-text-muted',
        };
    }
}
