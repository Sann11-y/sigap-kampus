<?php

namespace App\Models;

use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'source',
    'action',
    'user_id',
    'db_user',
    'table_name',
    'record_id',
    'old_values',
    'new_values',
    'ip_address',
    'created_at',
])]
class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const SOURCE_LARAVEL_APP = 'LARAVEL_APP';

    public const SOURCE_MYSQL_TRIGGER = 'MYSQL_TRIGGER';

    public const ACTION_LOGIN_FAILED = 'LOGIN_FAILED';

    public const ACTION_ACCESS_DENIED = 'ACCESS_DENIED';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Application user associated with this audit log, if known.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope query to a specific audit log source.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function fromSource(Builder $query, string $source): Builder
    {
        return $query->where('source', $source);
    }

    /**
     * Scope query to MySQL trigger events executed outside sigap_app@localhost.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function suspiciousDbUsers(Builder $query): Builder
    {
        return $query
            ->where('source', self::SOURCE_MYSQL_TRIGGER)
            ->where(function (Builder $subQuery): void {
                $subQuery
                    ->whereNull('db_user')
                    ->orWhere('db_user', '!=', 'sigap_app@localhost');
            });
    }
}
