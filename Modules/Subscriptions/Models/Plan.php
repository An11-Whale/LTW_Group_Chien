<?php

namespace Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Subscriptions\Enums\PlanStatus;

class Plan extends Model
{
    protected $table = 'sub_plans';

    /**
     * Only fields accepted from validated create/update payloads.
     * Workflow fields are managed by server-side services.
     *
     * @var list<string>
     */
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
}
