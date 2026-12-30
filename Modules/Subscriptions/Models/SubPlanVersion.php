<?php

namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Subscriptions\Enums\BillingCycle;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class SubPlanVersion extends Model
{
    protected $table = 'sub_plan_versions';

    protected $fillable = [
        'plan_id',
        'version_no',
        'status',
        'price',
        'currency',
        'billing_cycle',
        'effective_from',
        'effective_to',
        'renewal_policy',
        'pause_policy',
        'revision',
        'request_key',
        'created_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'plan_id' => 'integer',
            'version_no' => 'integer',
            'status' => PlanVersionStatus::class,
            'price' => 'decimal:2',
            'billing_cycle' => BillingCycle::class,
            'effective_from' => 'date:Y-m-d',
            'effective_to' => 'date:Y-m-d',
            'revision' => 'integer',
            'created_by' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(SubPlanEntitlement::class, 'plan_version_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(SubPlanApproval::class, 'plan_version_id');
    }
}