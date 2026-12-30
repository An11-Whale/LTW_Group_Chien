<?php

namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubPlanEntitlement extends Model
{
    protected $table = 'sub_plan_entitlements';

    protected $fillable = [
        'plan_version_id',
        'code',
        'name',
        'limit_value',
        'unit',
    ];

    protected function casts(): array
    {
        return [
            'plan_version_id' => 'integer',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(SubPlanVersion::class, 'plan_version_id');
    }
}