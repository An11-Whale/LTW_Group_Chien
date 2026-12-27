<?php

namespace Modules\Sign\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class UpdateRouteRequest extends SignFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->is_super_admin || $this->user()->can('access Sign'));
    }

    public function rules(): array
    {
        $routeTypes = config('sign_options.allowed_route_types', ['sequential', 'parallel']);
        $methods = config('sign_options.allowed_verification_methods', ['token', 'token_otp', 'sanctum_token']);

        return array_merge([
            'route_type' => ['required', 'string', Rule::in($routeTypes)],
            'verification_method' => ['nullable', 'string', Rule::in($methods)],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ], $this->signerRules());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $routeType = (string) $this->input('route_type');
            $this->validateSequentialSequences($v, $routeType);
        });
    }
}
