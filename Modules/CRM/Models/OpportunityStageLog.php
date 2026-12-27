<?php

declare(strict_types=1);

namespace Modules\CRM\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lịch sử chuyển giai đoạn cơ hội (CRM-AC-03).
 *
 * Bắt buộc ghi nhận: ai chuyển (`changed_by`), khi nào (`changed_at`),
 * từ giai đoạn/phiên bản nào sang giai đoạn/phiên bản nào, giá trị dự kiến tại thời điểm chuyển
 * và căn cứ chuyển bước (`evidence_reason`). Bản ghi chỉ thêm mới (append-only).
 */
class OpportunityStageLog extends Model
{
    protected $table = 'crm_opportunity_stage_logs';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'opportunity_id',
        'from_stage',
        'to_stage',
        'from_version',
        'to_version',
        'expected_value_snapshot',
        'evidence_reason',
        'changed_by',
        'changed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_version' => 'integer',
            'to_version' => 'integer',
            'expected_value_snapshot' => 'decimal:2',
            'changed_at' => 'datetime',
        ];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class, 'opportunity_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
