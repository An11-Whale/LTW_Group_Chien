<?php

namespace Modules\Subscriptions\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Enums\PlanVersionStatus;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Models\SubPlanEntitlement;
use Modules\Subscriptions\Models\SubPlanVersion;
use Modules\Subscriptions\Repositories\PlanVersionRepository;
use RuntimeException;

class PlanVersionService
{
    public function __construct(
        private readonly PlanVersionRepository $versions
    ) {
    }

    public function listByPlan(int $planId): Collection
    {
        Plan::query()->findOrFail($planId);

        return $this->versions->listByPlan($planId);
    }

    /**
     * @return array{version: SubPlanVersion, replayed: bool}
     */
    public function create(int $planId, array $data, ?int $actorId = null): array
    {
        $plan = Plan::query()->findOrFail($planId);
        $requestKey = $data['request_key'] ?? null;

        if ($requestKey !== null) {
            $existing = $this->versions->findByPlanAndRequestKey($plan->id, $requestKey);
            if ($existing !== null) {
                return ['version' => $existing, 'replayed' => true];
            }
        }

        $version = DB::transaction(function () use ($plan, $data, $actorId, $requestKey): SubPlanVersion {
            $version = SubPlanVersion::query()->create([
                'plan_id' => $plan->id,
                'version_no' => $this->versions->nextVersionNo($plan->id),
                'status' => PlanVersionStatus::Draft,
                'price' => $data['price'] ?? null,
                'currency' => $data['currency'] ?? config('subscriptions_options.default_currency', 'VND'),
                'billing_cycle' => $data['billing_cycle'] ?? 'month',
                'effective_from' => $data['effective_from'] ?? null,
                'effective_to' => $data['effective_to'] ?? null,
                'renewal_policy' => $data['renewal_policy'] ?? null,
                'pause_policy' => $data['pause_policy'] ?? null,
                'revision' => 1,
                'request_key' => $requestKey,
                'created_by' => $actorId,
            ]);

            $this->syncEntitlements($version, $data['entitlements'] ?? []);
            $version->load('entitlements');

            $this->recordAudit($version->id, 'created', null, $version->toArray(), $actorId);

            return $version;
        });

        return ['version' => $version, 'replayed' => false];
    }

    public function update(int $planId, int $versionId, array $data, ?int $actorId = null): SubPlanVersion
    {
        return DB::transaction(function () use ($planId, $versionId, $data, $actorId): SubPlanVersion {
            $version = $this->versions->findForPlanOrFail($planId, $versionId, lock: true);

            if ($version->status !== PlanVersionStatus::Draft) {
                throw new RuntimeException('VERSION_IMMUTABLE', 409);
            }

            if ((int) $data['expected_revision'] !== (int) $version->revision) {
                throw new RuntimeException('REVISION_CONFLICT', 409);
            }

            $before = $version->toArray();

            $version->fill([
                'price' => array_key_exists('price', $data) ? $data['price'] : $version->price,
                'currency' => $data['currency'] ?? $version->currency,
                'billing_cycle' => $data['billing_cycle'] ?? $version->billing_cycle,
                'effective_from' => array_key_exists('effective_from', $data) ? $data['effective_from'] : $version->effective_from,
                'effective_to' => array_key_exists('effective_to', $data) ? $data['effective_to'] : $version->effective_to,
                'renewal_policy' => array_key_exists('renewal_policy', $data) ? $data['renewal_policy'] : $version->renewal_policy,
                'pause_policy' => array_key_exists('pause_policy', $data) ? $data['pause_policy'] : $version->pause_policy,
            ]);
            $version->revision = $version->revision + 1;
            $version->save();

            if (array_key_exists('entitlements', $data)) {
                $this->syncEntitlements($version, $data['entitlements'] ?? []);
            }

            $version->load('entitlements');
            $this->recordAudit($version->id, 'updated', $before, $version->toArray(), $actorId);

            return $version;
        });
    }

    private function syncEntitlements(SubPlanVersion $version, array $entitlements): void
    {
        SubPlanEntitlement::query()->where('plan_version_id', $version->id)->delete();

        foreach ($entitlements as $item) {
            SubPlanEntitlement::query()->create([
                'plan_version_id' => $version->id,
                'code' => trim((string) $item['code']),
                'name' => trim((string) $item['name']),
                'limit_value' => $item['limit_value'] ?? null,
                'unit' => $item['unit'] ?? null,
            ]);
        }
    }

    private function recordAudit(int $entityId, string $action, ?array $before, array $after, ?int $actorId): void
    {
        DB::table('sub_audits')->insert([
            'entity_type' => 'sub_plan_version',
            'entity_id' => $entityId,
            'action' => $action,
            'before_state' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after_state' => json_encode($after, JSON_UNESCAPED_UNICODE),
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }
}