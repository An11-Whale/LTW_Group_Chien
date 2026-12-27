<?php

declare(strict_types=1);

namespace Modules\CRM\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cơ hội kinh doanh trong Pipeline (CRM-MF-03 / CRM-RQ-CORE-03).
 *
 * Lưu ý khả chuyển CSDL: cột `stage` dùng kiểu VARCHAR(40), không dùng ENUM đặc thù MySQL.
 * Giá trị `expected_value` là giá trị pipeline dự kiến, KHÔNG được hạch toán thành doanh thu đã ghi sổ.
 */
class Opportunity extends Model
{
    public const STAGE_DISCOVERY = 'discovery';
    public const STAGE_PROPOSAL = 'proposal';
    public const STAGE_NEGOTIATION = 'negotiation';
    public const STAGE_WON = 'won';
    public const STAGE_LOST = 'lost';

    /** @var list<string> */
    public const STAGES = [
        self::STAGE_DISCOVERY,
        self::STAGE_PROPOSAL,
        self::STAGE_NEGOTIATION,
        self::STAGE_WON,
        self::STAGE_LOST,
    ];

    /** @var list<string> */
    public const OPEN_STAGES = [
        self::STAGE_DISCOVERY,
        self::STAGE_PROPOSAL,
        self::STAGE_NEGOTIATION,
    ];

    /** @var list<string> */
    public const CLOSED_STAGES = [
        self::STAGE_WON,
        self::STAGE_LOST,
    ];

    protected $table = 'crm_opportunities';

    /** @var list<string> */
    protected $fillable = [
        'opportunity_code',
        'idempotency_key',
        'lead_id',
        'customer_id',
        'title',
        'need_summary',
        'stage',
        'probability',
        'expected_value',
        'currency',
        'expected_close_date',
        'outcome_reason',
        'owner_id',
        'team_code',
        'next_step',
        'closed_at',
        'reopened_count',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'expected_value' => 'decimal:2',
            'expected_close_date' => 'date',
            'closed_at' => 'datetime',
            'reopened_count' => 'integer',
            'version' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(OpportunityStageLog::class, 'opportunity_id')
            ->orderByDesc('changed_at')
            ->orderByDesc('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'opportunity_id')
            ->orderBy('due_at');
    }

    public function scopeForTeam(Builder $query, string $teamCode): Builder
    {
        return $query->where('team_code', $teamCode);
    }

    public function scopeForOwner(Builder $query, int $ownerId): Builder
    {
        return $query->where('owner_id', $ownerId);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('stage', self::OPEN_STAGES);
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->whereIn('stage', self::CLOSED_STAGES);
    }

    public function isClosed(): bool
    {
        return in_array($this->stage, self::CLOSED_STAGES, true);
    }

    public function isOpen(): bool
    {
        return in_array($this->stage, self::OPEN_STAGES, true);
    }

    public function matchesVersion(int $expectedVersion): bool
    {
        return (int) $this->version === $expectedVersion;
    }
}
