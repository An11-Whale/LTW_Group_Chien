<?php

namespace Modules\Subscriptions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Subscriptions\Enums\BillingCycle;

class StorePlanVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $currencies = config('subscriptions_options.allowed_currencies', ['VND', 'USD']);
        $cycles = array_map(static fn (BillingCycle $c): string => $c->value, BillingCycle::cases());

        return [
            'price' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3', Rule::in($currencies)],
            'billing_cycle' => ['sometimes', 'string', Rule::in($cycles)],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'renewal_policy' => ['nullable', 'string', 'max:2000'],
            'pause_policy' => ['nullable', 'string', 'max:2000'],
            'expected_revision' => ['required', 'integer', 'min:1'],
            'entitlements' => ['nullable', 'array'],
            'entitlements.*.code' => ['required', 'string', 'max:80', 'distinct'],
            'entitlements.*.name' => ['required', 'string', 'max:150'],
            'entitlements.*.limit_value' => ['nullable', 'string', 'max:100'],
            'entitlements.*.unit' => ['nullable', 'string', 'max:40'],
        ];
    }
}