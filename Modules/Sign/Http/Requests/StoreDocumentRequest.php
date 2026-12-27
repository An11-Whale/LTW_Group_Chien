<?php

namespace Modules\Sign\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends SignFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ($this->user()->is_super_admin || $this->user()->can('access Sign'));
    }

    protected function prepareForValidation(): void
    {
        $this->decodeSignersIfJson();

        if (! $this->filled('idempotency_key') && $this->header('Idempotency-Key')) {
            $this->merge(['idempotency_key' => trim((string) $this->header('Idempotency-Key'))]);
        }
    }

    public function rules(): array
    {
        $extensions = implode(',', config('sign_options.allowed_extensions', ['pdf', 'docx', 'png', 'jpg', 'jpeg']));
        $maxKb = (int) config('sign_options.max_upload_kb', 20480);
        $routeTypes = config('sign_options.allowed_route_types', ['sequential', 'parallel']);
        $methods = config('sign_options.allowed_verification_methods', ['token', 'token_otp', 'sanctum_token']);

        return array_merge([
            'source_module' => ['required', 'string', 'max:64'],
            'source_id' => ['required', 'integer', 'min:1'],
            'document_name' => ['required', 'string', 'max:255'],
            'document_version' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'parent_document_id' => ['nullable', 'integer', 'exists:sign_documents,id'],
            'route_type' => ['nullable', 'string', Rule::in($routeTypes)],
            'verification_method' => ['nullable', 'string', Rule::in($methods)],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'checksum' => ['nullable', 'string', 'regex:/^[a-fA-F0-9]{64}$/D'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'file' => ['required', 'file', 'extensions:'.$extensions, 'max:'.$maxKb],
        ], $this->signerRules());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $routeType = (string) ($this->input('route_type') ?: 'sequential');
            $this->validateSequentialSequences($v, $routeType);

            $file = $this->file('file');
            if ($file !== null && strlen($file->getClientOriginalName()) > 240) {
                $v->errors()->add('file', 'Original filename must not exceed 240 characters.');
            }
        });
    }
}
