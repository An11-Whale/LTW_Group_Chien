<?php

namespace Modules\Sign\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Bộ chứng cứ chỉ được ghi một lần (SIG-FR-04, SIG-FR-05). */
class SignEvidence extends Model
{
    protected $table = 'sign_evidences';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Chứng cứ không được sửa.'));
        static::deleting(fn () => throw new LogicException('Chứng cứ không được xóa.'));
    }

    public function isIntact(): bool
    {
        return hash_equals($this->payload_sha256, hash('sha256', $this->payload));
    }
}
