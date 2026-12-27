<?php

declare(strict_types=1);

namespace Modules\CRM\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hoạt động chăm sóc khách hàng & lịch hẹn (CRM-MF-04 / CRM-RQ-CORE-04 / CRM-AC-04).
 *
 * Lưu ý khả chuyển CSDL: `activity_type` và `status` dùng kiểu VARCHAR, không dùng ENUM MySQL.
 * Quy tắc CRM-AC-04: KHÔNG tự động chuyển `status = completed` khi đến hoặc quá `due_at`;
 * bắt buộc người thực hiện ghi nhận kết quả thực tế (`outcome`).
 */
class Activity extends Model
{
    public const TYPE_CALL = 'call';
    public const TYPE_MEETING = 'meeting';
    public const TYPE_REMINDER = 'reminder';
    public const TYPE_EMAIL = 'email';
    public const TYPE_TASK = 'task';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_CALL,
        self::TYPE_MEETING,
        self::TYPE_REMINDER,
        self::TYPE_EMAIL,
        self::TYPE_TASK,
    ];

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    protected $table = 'crm_activities';

    /** @var list<string> */
    protected $fillable = [
        'customer_id',
        'opportunity_id',
        'lead_id',
        'activity_type',
        'subject',
        'description',
        'due_at',
        'timezone',
        'assignee_id',
        'delegated_from_id',
        'delegation_reason',
        'team_code',
        'is_private',
        'status',
        'outcome',
        'completed_at',
        'reminder_key',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'is_private' => 'boolean',
            'completed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class, 'opportunity_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function delegatedFrom(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delegated_from_id');
    }

    /**
     * Chỉ trả về hoạt động thuộc đúng team của người dùng.
     * Người ngoài team không được đọc bất kỳ hồ sơ hay ghi chú riêng (`is_private = true`) nào.
     */
    public function scopeVisibleToTeam(Builder $query, string $teamCode): Builder
    {
        return $query->where('team_code', $teamCode);
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SCHEDULED)
            ->where('due_at', '<', now());
    }

    /**
     * Quá hạn nhắc nhưng vẫn giữ trạng thái `scheduled` cho tới khi người dùng ghi kết quả (CRM-AC-04).
     */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_SCHEDULED
            && $this->due_at !== null
            && $this->due_at->isPast();
    }

    public function matchesVersion(int $expectedVersion): bool
    {
        return (int) $this->version === $expectedVersion;
    }
}
