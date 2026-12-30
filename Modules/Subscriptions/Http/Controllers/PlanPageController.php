<?php

namespace Modules\Subscriptions\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Models\Plan;
use Modules\Subscriptions\Services\PlanService;

class PlanPageController
{
    public function index(Request $request, PlanService $planService): View
    {
        $filters = [
            'q' => $request->query('q'),
            'status' => $request->query('status'),
            'per_page' => (int) config('subscriptions_options.page_size', 20),
        ];

        $plans = $planService->paginate($filters);

        return view('subscriptions::plans.index', [
            'plans' => $plans,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('subscriptions::plans.create');
    }

    public function show(int $plan): View
    {
        $planModel = Plan::query()
            ->with([
                'activeVersion.entitlements',
                'versions.entitlements',
                'versions.approvals',
            ])
            ->findOrFail($plan);

        $versionIds = $planModel->versions->pluck('id')->all();

        $audits = DB::table('sub_audits')
            ->where(function ($query) use ($planModel, $versionIds): void {
                $query->where(function ($q) use ($planModel): void {
                    $q->where('entity_type', 'sub_plan')
                        ->where('entity_id', $planModel->id);
                });

                if ($versionIds !== []) {
                    $query->orWhere(function ($q) use ($versionIds): void {
                        $q->where('entity_type', 'sub_plan_version')
                            ->whereIn('entity_id', $versionIds);
                    });
                }
            })
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('subscriptions::plans.show', [
            'plan' => $planModel,
            'audits' => $audits,
        ]);
    }
}