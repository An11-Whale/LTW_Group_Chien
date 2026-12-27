<?php

namespace Modules\CRM\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUALIFIED = 'qualified';
    public const STATUS_DISQUALIFIED = 'disqualified';
    public const STATUS_CONVERTED = 'converted';

    public const DUPLICATE_CLEAR = 'clear';
    public const DUPLICATE_NEEDS_REVIEW = 'needs_review';
    public const DUPLICATE_REVIEWED = 'reviewed';

    public const CONSENT_UNKNOWN = 'unknown';
    public const CONSENT_OPT_IN = 'opt_in';
    public const CONSENT_OPT_OUT = 'opt_out';

    public const CONSENT_STATUSES = [
        self::CONSENT_UNKNOWN,
        self::CONSENT_OPT_IN,
        self::CONSENT_OPT_OUT,
    ];

    public const SOURCES = [
        'web_form',
        'email',
        'phone_inbound',
        'referral',
        'event',
        'csv_import',
        'manual',
    ];

    protected $table = 'crm_leads';

    protected $fillable = [
        'lead_code',
        'idempotency_key',
        'source',
        'source_external_id',
        'name',
        'company_name',
        'email',
        'normalized_email',
        'phone',
        'normalized_phone',
        'address',
        'industry',
        'need_type',
        'need_summary',
        'consent_status',
        'owner_id',
        'team_code',
        'first_contact_due_at',
    ];

    protected function casts(): array
    {
        return [
            'completeness_score' => 'decimal:2',
            'first_contact_due_at' => 'datetime',
            'converted_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class, 'lead_id');
    }

    public function scopeVisibleTo(Builder $query, User $user, ?string $teamCode = null): Builder
    {
        if ($user->is_super_admin || $user->can('crm.leads.view_all')) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user, $teamCode) {
            $q->where('owner_id', $user->id);
            if (!empty($teamCode)) {
                $q->orWhere('team_code', $teamCode);
            }
        });
    }

    public static function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $value = mb_strtolower(trim($email));
        return $value === '' ? null : $value;
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/[^\d+]/', '', trim($phone));
        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '+84')) {
            $digits = '0' . substr($digits, 3);
        } elseif (str_starts_with($digits, '84') && strlen($digits) >= 11) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }

    public function computeCompletenessScore(): float
    {
        $fields = [
            $this->name,
            $this->company_name,
            $this->email,
            $this->phone,
            $this->industry,
            $this->need_type,
            $this->need_summary,
            $this->source,
        ];

        $filled = 0;
        foreach ($fields as $value) {
            if (is_string($value) && trim($value) !== '') {
                $filled++;
            }
        }

        return round($filled / count($fields), 2);
    }

    public function missingQualificationFields(): array
    {
        $missing = [];

        if (trim((string) $this->name) === '') {
            $missing[] = 'name';
        }
        if (trim((string) $this->email) === '' && trim((string) $this->phone) === '') {
            $missing[] = 'email_or_phone';
        }
        if (trim((string) $this->need_summary) === '') {
            $missing[] = 'need_summary';
        }
        if (trim((string) $this->source) === '') {
            $missing[] = 'source';
        }

        return $missing;
    }

    public function toAi01Snapshot(int $activityCountBeforeCutoff = 0, int $sameCustomerPriorOpps = 0): array
    {
        $daysSinceCreated = $this->created_at ? (int) $this->created_at->diffInDays(now()) : 0;

        return [
            'lead_code' => $this->lead_code,
            'source' => $this->source,
            'industry' => $this->industry,
            'need_type' => $this->need_type,
            'need_summary' => $this->need_summary,
            'completeness_score' => (float) ($this->completeness_score ?: $this->computeCompletenessScore()),
            'consent_status' => $this->consent_status ?? self::CONSENT_UNKNOWN,
            'activity_count_before_cutoff' => max(0, $activityCountBeforeCutoff),
            'days_since_created' => max(0, $daysSinceCreated),
            'same_customer_prior_opps' => max(0, $sameCustomerPriorOpps),
        ];
    }
}
