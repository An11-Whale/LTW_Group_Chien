<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CRM\Models\Lead;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access CRM') ?? false;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'source' => ['required', 'string', Rule::in(Lead::SOURCES)],
            'source_external_id' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:200'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255', 'required_without:phone'],
            'phone' => ['nullable', 'string', 'max:50', 'required_without:email'],
            'address' => ['nullable', 'string', 'max:500'],
            'industry' => ['nullable', 'string', 'max:100'],
            'need_type' => ['nullable', 'string', 'max:100'],
            'need_summary' => ['nullable', 'string', 'max:2000'],
            'consent_status' => ['required', 'string', Rule::in(Lead::CONSENT_STATUSES)],
            'team_code' => ['required', 'string', 'max:64'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'first_contact_due_at' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'Thiếu khóa chống gửi lặp (idempotency_key).',
            'email.required_without' => 'Cần nhập ít nhất email hoặc số điện thoại liên hệ.',
            'phone.required_without' => 'Cần nhập ít nhất số điện thoại hoặc email liên hệ.',
        ];
    }
}
