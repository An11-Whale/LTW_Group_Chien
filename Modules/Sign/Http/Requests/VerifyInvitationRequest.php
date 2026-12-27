<?php

namespace Modules\Sign\Http\Requests;

class VerifyInvitationRequest extends SignFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->is_super_admin || $this->user()->can('access Sign'));
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'min:16', 'max:256'],
            'document_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
