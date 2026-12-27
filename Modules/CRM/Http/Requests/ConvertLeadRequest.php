<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access CRM') ?? false;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'version' => ['required', 'integer', 'min:1'],
            'customer_mode' => ['required', 'string', Rule::in(['existing', 'new'])],
            'existing_customer_id' => ['required_if:customer_mode,existing', 'nullable', 'integer', 'min:1'],
            'opportunity_title' => ['required', 'string', 'max:200'],
            'expected_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'currency' => ['nullable', 'string', Rule::in(['VND', 'USD'])],
            'expected_close_date' => ['nullable', 'date'],
            'need_summary' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'existing_customer_id.required_if' => 'Phải chọn hồ sơ khách hàng hiện hữu khi liên kết khách cũ.',
        ];
    }
}
