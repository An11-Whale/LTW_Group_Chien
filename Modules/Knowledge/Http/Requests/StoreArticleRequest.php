<?php

namespace Modules\Knowledge\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Knowledge\Policies\ArticlePolicy;

final class StoreArticleRequest extends FormRequest
{
    protected function getRedirectUrl(): string
    {
        $id = $this->route('article');
        return $id ? route('modules.knowledge.articles.edit', $id) : route('modules.knowledge.articles.create');
    }

    public function authorize(ArticlePolicy $policy): bool
    {
        return $policy->create($this->user(), null);
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        if (is_string($title)) {
            $this->merge(['title' => trim($title)]);
        }
        $topic = $this->input('topic_id');
        if (is_string($topic) && ($id = filter_var($topic, FILTER_VALIDATE_INT)) !== false) {
            $this->merge(['topic_id' => $id]);
        }
        $body = $this->input('content');
        if (is_string($body)) {
            $this->merge(['content' => str_replace(["\r\n", "\r"], "\n", $body)]);
        }
    }

    public function rules(): array
    {
        $edit = (bool) $this->route('article');

        return [
            'parent_id'=>['nullable','integer','min:1'],
            'files'=>['sometimes','array','list','max:12'],
            'files.*'=>['integer','min:1','distinct'],
            'references'=>['nullable','string','max:8000','not_regex:/\x00/'],
            'base'=>$edit ? ['required','integer','min:1'] : ['missing'],
            'reason'=>$edit ? ['required','string','max:300','not_regex:/\x00/'] : ['missing'],
            'topic_id' => ['bail', 'required', 'integer:strict', 'min:1'],
            'title' => ['bail', 'required', 'string', 'max:200', 'not_regex:/\x00/'],
            'content' => ['bail', 'required', 'string', 'max:50000', 'not_regex:/\x00/'],
            'idempotency_key' => ['bail', 'required', 'string', 'uuid'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), array_keys($this->rules()), ['_token'])) {
                $validator->errors()->add('form', 'Form có trường không được phép. Hãy kiểm tra và gửi lại.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'base.*'=>'Phiên bản gốc không hợp lệ. Hãy mở lại bài.',
            'reason.*'=>'Nhập lý do cập nhật tối đa 300 ký tự.',
            'parent_id.*'=>'Chọn bài cha hợp lệ.',
            'files.*'=>'Chọn tối đa 12 phiên bản tệp hợp lệ.',
            'references.*'=>'Danh sách liên kết tối đa 8.000 ký tự.',
            'topic_id.*' => 'Hãy chọn một chủ đề hợp lệ.',
            'title.required' => 'Hãy nhập tiêu đề.',
            'title.*' => 'Tiêu đề phải là văn bản hợp lệ, tối đa 200 ký tự.',
            'content.required' => 'Hãy nhập nội dung.',
            'content.*' => 'Nội dung phải là văn bản hợp lệ, tối đa 50.000 ký tự.',
            'idempotency_key.*' => 'Khóa lưu nháp không hợp lệ. Hãy kiểm tra nội dung và gửi lại.',
        ];
    }
}
