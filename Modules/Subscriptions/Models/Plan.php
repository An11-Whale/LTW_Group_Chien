<?php

namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscriptions\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'sub_plans';

    protected $fillable = [
        'code',
        'name',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
            'active_version_id' => 'integer',
            'revision' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SubPlanVersion::class, 'plan_id')->orderByDesc('version_no');
    }

    public function activeVersion(): BelongsTo
    {
        return $this->belongsTo(SubPlanVersion::class, 'active_version_id');
    }
}
