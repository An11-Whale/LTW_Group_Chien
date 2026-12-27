<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CRM\Models\Lead;

class ImportLeadsRequest extends FormRequest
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
            'team_code' => ['required', 'string', 'max:64'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048', 'required_without:rows'],
            'rows' => ['nullable', 'array', 'min:1', 'max:200', 'required_without:csv_file'],
            'rows.*' => ['required', 'array:source_external_id,name,company_name,email,phone,address,industry,need_type,need_summary,consent_status'],
            'rows.*.source_external_id' => ['nullable', 'string', 'max:120'],
            'rows.*.name' => ['required', 'string', 'max:200'],
            'rows.*.company_name' => ['nullable', 'string', 'max:200'],
            'rows.*.email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'rows.*.phone' => ['nullable', 'string', 'max:50'],
            'rows.*.address' => ['nullable', 'string', 'max:500'],
            'rows.*.industry' => ['nullable', 'string', 'max:100'],
            'rows.*.need_type' => ['nullable', 'string', 'max:100'],
            'rows.*.need_summary' => ['nullable', 'string', 'max:2000'],
            'rows.*.consent_status' => ['nullable', 'string', Rule::in(Lead::CONSENT_STATUSES)],
        ];
    }
}
