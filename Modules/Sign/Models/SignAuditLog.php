<?php

namespace Modules\Sign\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignAuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'sign_audit_logs';

    protected $fillable = [
        'document_id',
        'signer_id',
        'invitation_id',
        'actor_id',
        'event',
        'from_status',
        'to_status',
        'document_checksum',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'signer_id' => 'integer',
            'invitation_id' => 'integer',
            'actor_id' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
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

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(SignInvitation::class, 'invitation_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
