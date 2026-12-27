<?php

namespace Modules\Sign\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Modules\Sign\Support\ApiResponse;

abstract class SignFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponse::error('VALIDATION_ERROR', 'Validation failed', 422, $validator->errors()->toArray())
        );
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            ApiResponse::error('FORBIDDEN', 'This action is unauthorized.', 403)
        );
    }

    protected function signerRules(): array
    {
        $roles = config('sign_options.allowed_roles', ['approver', 'signer', 'reviewer', 'witness']);
        $methods = config('sign_options.allowed_verification_methods', ['token', 'token_otp', 'sanctum_token']);

        return [
            'signers' => ['required', 'array', 'min:1', 'max:50'],
            'signers.*.user_id' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'signers.*.role' => ['required', 'string', Rule::in($roles)],
            'signers.*.sequence' => ['required', 'integer', 'min:1', 'max:100'],
            'signers.*.verification_method' => ['nullable', 'string', Rule::in($methods)],
            'signers.*.signature_positions' => ['nullable', 'array', 'max:20'],
            'signers.*.signature_positions.*.page' => ['required_with:signers.*.signature_positions', 'integer', 'min:1'],
            'signers.*.signature_positions.*.x' => ['required_with:signers.*.signature_positions', 'numeric', 'min:0'],
            'signers.*.signature_positions.*.y' => ['required_with:signers.*.signature_positions', 'numeric', 'min:0'],
            'signers.*.signature_positions.*.width' => ['nullable', 'numeric', 'min:1'],
            'signers.*.signature_positions.*.height' => ['nullable', 'numeric', 'min:1'],
            'signers.*.signature_positions.*.label' => ['nullable', 'string', 'max:100'],
            'signers.*.signature_positions.*.required' => ['nullable', 'boolean'],
        ];
    }

    protected function decodeSignersIfJson(): void
    {
        $signers = $this->input('signers');
        if (is_string($signers)) {
            $decoded = json_decode($signers, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->merge(['signers' => $decoded]);
            }
        }
    }

    protected function validateSequentialSequences(Validator $validator, string $routeType): void
    {
        if ($routeType !== 'sequential') {
            return;
        }

        $signers = $this->input('signers');
        if (! is_array($signers)) {
            return;
        }

        $sequences = [];
        foreach ($signers as $index => $signer) {
            if (! is_array($signer) || ! isset($signer['sequence']) || ! is_numeric($signer['sequence'])) {
                continue;
            }
            $seq = (int) $signer['sequence'];
            if (isset($sequences[$seq])) {
                $validator->errors()->add(
                    "signers.{$index}.sequence",
                    'Sequential route does not allow duplicate sequence numbers.'
                );
            }
            $sequences[$seq] = true;
        }
    }
}
