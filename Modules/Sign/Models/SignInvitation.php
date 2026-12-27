<?php

namespace Modules\Sign\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignInvitation extends Model
{
    protected $table = 'sign_invitations';

    protected $fillable = [
        'document_id',
        'signer_id',
        'token_hash',
        'verification_method',
        'failed_attempts',
        'max_attempts',
        'expires_at',
        'verified_at',
        'revoked_at',
        'revoked_reason',
        'issued_by',
        'idempotency_key',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'signer_id' => 'integer',
            'failed_attempts' => 'integer',
            'max_attempts' => 'integer',
            'issued_by' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SignDocument::class, 'document_id');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(Signer::class, 'signer_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
