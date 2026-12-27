<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CRM\Models\Lead;

class QualifyLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access CRM') ?? false;
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'string', Rule::in([Lead::STATUS_QUALIFIED, Lead::STATUS_DISQUALIFIED])],
            'industry' => ['nullable', 'string', 'max:100'],
            'need_type' => ['nullable', 'string', 'max:100'],
            'need_summary' => ['nullable', 'string', 'max:2000'],
            'disqualification_reason' => ['required_if:decision,disqualified', 'nullable', 'string', 'min:5', 'max:1000'],
            'decision_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'disqualification_reason.required_if' => 'Bắt buộc ghi rõ lý do loại khi đánh dấu Lead không phù hợp.',
        ];
    }
}
