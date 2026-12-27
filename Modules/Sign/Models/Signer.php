<?php

namespace Modules\Sign\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Signer extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_READY = 'ready';
    public const STATUS_SIGNED = 'signed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const VERIFY_UNVERIFIED = 'unverified';
    public const VERIFY_VERIFIED = 'verified';
    public const VERIFY_FAILED = 'failed';

    protected $table = 'sign_signers';

    protected $fillable = [
        'document_id',
        'user_id',
        'role',
        'sequence',
        'signing_status',
        'verification_method',
        'verification_status',
        'signature_positions',
        'verified_at',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'user_id' => 'integer',
            'sequence' => 'integer',
            'signature_positions' => 'array',
            'verified_at' => 'datetime',
            'signed_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(SignDocument::class, 'document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function route(): HasOne
    {
        return $this->hasOne(SignRoute::class, 'signer_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SignInvitation::class, 'signer_id');
    }
}
