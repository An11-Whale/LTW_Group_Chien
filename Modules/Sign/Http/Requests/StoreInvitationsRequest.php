<?php

namespace Modules\Sign\Http\Requests;

class StoreInvitationsRequest extends SignFormRequest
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
            'signer_ids' => ['nullable', 'array', 'min:1', 'max:50'],
            'signer_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'expires_in_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
