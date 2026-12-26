<?php

namespace Modules\\Subscriptions\\Http\\Requests;

use Illuminate\\Foundation\\Http\\FormRequest;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subscriptions.plans.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($this->input('code'))) {
            $normalized['code'] = strtoupper(trim($this->input('code')));
        }

        if (is_string($this->input('name'))) {
            $normalized['name'] = trim($this->input('name'));
        }

        if (is_string($this->input('description'))) {
            $description = trim($this->input('description'));
            $normalized['description'] = $description === '' ? null : $description;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'min:2',
                'max:50',
                'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
            ],
            'name' => [
                'required',
                'string',
                'min:2',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Mã gói dịch vụ là bắt buộc.',
            'code.min' => 'Mã gói dịch vụ phải có ít nhất 2 ký tự.',
            'code.max' => 'Mã gói dịch vụ không được vượt quá 50 ký tự.',
            'code.regex' => 'Mã gói chỉ gồm chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.',
            'name.required' => 'Tên gói dịch vụ là bắt buộc.',
            'name.min' => 'Tên gói dịch vụ phải có ít nhất 2 ký tự.',
            'name.max' => 'Tên gói dịch vụ không được vượt quá 150 ký tự.',
            'description.max' => 'Mô tả không được vượt quá 2000 ký tự.',
        ];
    }
}
