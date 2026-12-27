<?php

namespace Modules\Sign\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SignDocument extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    public const ROUTE_SEQUENTIAL = 'sequential';
    public const ROUTE_PARALLEL = 'parallel';

    protected $table = 'sign_documents';

    protected $fillable = [
        'source_module',
        'source_id',
        'document_name',
        'original_filename',
        'mime_type',
        'file_size',
        'file_path',
        'checksum',
        'document_version',
        'route_version',
        'parent_document_id',
        'status',
        'route_type',
        'verification_method',
        'idempotency_key',
        'request_hash',
        'published_at',
        'expires_at',
        'locked_at',
        'created_by',
    ];

    protected $hidden = [
        'file_path',
        'request_hash',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'file_size' => 'integer',
            'document_version' => 'integer',
            'route_version' => 'integer',
            'parent_document_id' => 'integer',
            'created_by' => 'integer',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parentDocument(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_document_id');
    }

    public function childVersions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_document_id');
    }

    public function signers(): HasMany
    {
        return $this->hasMany(Signer::class, 'document_id')->orderBy('sequence')->orderBy('id');
    }

    public function routes(): HasMany
    {
        return $this->hasMany(SignRoute::class, 'document_id')->orderBy('sequence')->orderBy('id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SignInvitation::class, 'document_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(SignAuditLog::class, 'document_id')->orderBy('id');
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->is_super_admin) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user): void {
            $q->where('created_by', $user->id)
                ->orWhereHas('signers', fn (Builder $s) => $s->where('user_id', $user->id));
        });
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_REJECTED,
            self::STATUS_EXPIRED,
            self::STATUS_REVOKED,
        ], true);
    }

    /**
     * Immutable snapshot fingerprint for downstream MF-03/MF-04 and AI-01/AI-02 staleness checks (SYS-02).
     */
    public function snapshotFingerprint(): string
    {
        return hash('sha256', implode('|', [
            (string) $this->id,
            (string) $this->document_version,
            (string) ($this->route_version ?? 1),
            strtolower((string) $this->checksum),
        ]));
    }
}
