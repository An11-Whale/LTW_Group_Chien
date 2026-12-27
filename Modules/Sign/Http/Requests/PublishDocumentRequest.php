<?php

namespace Modules\Sign\Http\Requests;

class PublishDocumentRequest extends SignFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->is_super_admin || $this->user()->can('access Sign'));
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('idempotency_key') && $this->header('Idempotency-Key')) {
            $this->merge(['idempotency_key' => trim((string) $this->header('Idempotency-Key'))]);
        }
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
