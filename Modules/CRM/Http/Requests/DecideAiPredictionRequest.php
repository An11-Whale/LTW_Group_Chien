<?php

namespace Modules\CRM\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideAiPredictionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access CRM') ?? false;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['accepted', 'rejected'])],
            'decision_reason' => ['required', 'string', 'min:3', 'max:1000'],
            'subject_version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision_reason.required' => 'Bắt buộc ghi lý do khi chấp nhận hoặc từ chối gợi ý AI.',
        ];
    }
}
