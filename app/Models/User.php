<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable([
    'identity_number',
    'name',
    'email',
    'password',
    'role',
    'reporter_type',
    'phone_number',
    'avatar_path',
    'is_active',
])]
#[Hidden([
    'password',
    'remember_token',
    'phone_number',
])]
/** Akun pengguna 4 peran dengan hash Bcrypt otomatis & enkripsi AES-256 nomor telepon. */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const ROLE_PELAPOR = 'pelapor';

    public const ROLE_PETUGAS = 'petugas';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPERADMIN = 'superadmin';

    public const REPORTER_MAHASISWA = 'mahasiswa';

    public const REPORTER_DOSEN = 'dosen';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Hash Bcrypt otomatis & enkripsi AES-256-CBC sisi PHP agar kunci tidak tercatat di log MySQL.
            'password' => 'hashed',
            'phone_number' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Laporan fasilitas yang dikirim pengguna ini.
     *
     * @return HasMany<FacilityReport, $this>
     */
    public function facilityReports(): HasMany
    {
        return $this->hasMany(FacilityReport::class, 'reporter_id');
    }

    /**
     * Tiket perbaikan yang ditugaskan ke teknisi ini.
     *
     * @return HasMany<FacilityReport, $this>
     */
    public function assignedFacilityReports(): HasMany
    {
        return $this->hasMany(FacilityReport::class, 'assigned_to');
    }

    /**
     * Barang Lost & Found yang diposting pengguna ini.
     *
     * @return HasMany<LostFoundItem, $this>
     */
    public function lostFoundItems(): HasMany
    {
        return $this->hasMany(LostFoundItem::class, 'reporter_id');
    }

    /**
     * Pengajuan klaim barang oleh pengguna ini.
     *
     * @return HasMany<ItemClaim, $this>
     */
    public function itemClaims(): HasMany
    {
        return $this->hasMany(ItemClaim::class, 'claimant_id');
    }

    /**
     * Klaim barang yang diverifikasi admin ini.
     *
     * @return HasMany<ItemClaim, $this>
     */
    public function verifiedItemClaims(): HasMany
    {
        return $this->hasMany(ItemClaim::class, 'verified_by');
    }

    /**
     * Notifikasi milik pengguna ini.
     *
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    /**
     * Entri audit log yang terkait dengan pengguna ini.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    /**
     * Filter hanya akun aktif.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Filter berdasarkan peran aplikasi.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function withRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    public function isPelapor(): bool
    {
        return $this->role === self::ROLE_PELAPOR;
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_PETUGAS => 'petugas.tasks.index',
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_SUPERADMIN => 'superadmin.dashboard',
            default => 'pelapor.dashboard',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_PETUGAS => 'Petugas Sarpras',
            self::ROLE_ADMIN => 'Admin Sarpras',
            self::ROLE_SUPERADMIN => 'Superadmin',
            default => match ($this->reporter_type) {
                self::REPORTER_DOSEN => 'Pelapor (Dosen)',
                self::REPORTER_MAHASISWA => 'Pelapor (Mahasiswa)',
                default => 'Pelapor',
            },
        };
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : 'SK';
    }
}
