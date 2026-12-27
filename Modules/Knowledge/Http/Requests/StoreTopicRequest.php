<?php

namespace Modules\Knowledge\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Knowledge\Models\Topic;

final class StoreTopicRequest extends FormRequest
{
    protected $redirectRoute = 'modules.knowledge.index';

    public function authorize(): bool
    {
        // Quyền tạo gốc và tạo con có thể khác nhau. TopicService kiểm tra đúng cha khi ghi.
        return $this->user()?->can('access Knowledge') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        if (is_string($name)) {
            $this->merge(['name' => Topic::normalizeName($name)]);
        }

        $parent = $this->input('parent_id');
        if (is_string($parent) && ($id = filter_var($parent, FILTER_VALIDATE_INT)) !== false) {
            $this->merge(['parent_id' => $id]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'regex:/^[^\x00]+$/uD', 'max:120'],
            'parent_id' => ['bail', 'nullable', 'integer:strict', 'min:1'],
            'idempotency_key' => ['bail', 'required', 'string', 'uuid'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $extra = array_diff(array_keys($this->all()), array_keys($this->rules()), ['_token']);
            if ($extra) {
                $validator->errors()->add('name', 'Form tạo chủ đề chứa trường không được phép.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Hãy nhập tên chủ đề.',
            'name.string' => 'Tên chủ đề phải là văn bản.',
            'name.regex' => 'Tên chủ đề chứa ký tự không hợp lệ.',
            'name.max' => 'Tên chủ đề tối đa 120 ký tự.',
            'parent_id.*' => 'Hãy chọn chủ đề cha hợp lệ.',
            'idempotency_key.*' => 'Khóa tạo chủ đề không hợp lệ. Hãy kiểm tra và gửi lại.',
        ];
    }
}
