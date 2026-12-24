<?php

namespace Modules\Subscriptions\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class SubPlanApproval extends Model
{
    protected $table = 'sub_plan_approvals';

    protected $guarded = ['id'];

    public $timestamps = false;

    /**
     * Cast các trường trạng thái và hành động sang PHP Enum.
     */
    protected function casts(): array
    {
        return [
            'action' => ApprovalAction::class,
            'from_status' => PlanVersionStatus::class,
            'to_status' => PlanVersionStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Người thực hiện hành động Approval.
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}