<?php

namespace Modules\Sign\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Sign\Models\SignDocument;

class IndexDocumentRequest extends SignFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->is_super_admin || $this->user()->can('access Sign'));
    }

    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    SignDocument::STATUS_DRAFT,
                    SignDocument::STATUS_PENDING,
                    SignDocument::STATUS_IN_PROGRESS,
                    SignDocument::STATUS_COMPLETED,
                    SignDocument::STATUS_REJECTED,
                    SignDocument::STATUS_EXPIRED,
                    SignDocument::STATUS_REVOKED,
                ]),
            ],
            'source_module' => ['nullable', 'string', 'max:64'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
