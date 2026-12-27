<?php

namespace Modules\Sign\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignDecision extends Model
{
    protected $table = 'sign_decisions';

    protected $fillable = [
        'document_id',
        'signer_id',
        'decision',
        'reason',
        'checksum',
        'idempotency_key',
        'evidence',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'signer_id' => 'integer',
            'evidence' => 'array',
            'decided_at' => 'datetime',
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
}
