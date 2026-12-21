<?php

namespace App\Training;

use Illuminate\Support\Facades\Validator;

/**
 * Hợp đồng cho ví dụ trong Modules/<Code>/Examples/Workflow.php.
 *
 * Chỉ dùng để học: dữ liệu nằm trong training_* và KHÔNG tạo chứng từ thật.
 * Quy tắc nghiệp vụ riêng ở module, còn quyền/transaction/queue ở runtime chung.
 * SV không được biến một kết quả "passed" thành ghi sổ, thu tiền hay xuất kho.
 */
abstract class Workflow
{
    abstract public function title(): string;
    abstract public function requirement(): string;
    abstract public function rules(): array;
    abstract public function sample(): array;
    abstract public function evaluate(array $data): array;

    public function validate(array $data): array
    {
        // Whitelist cả root và nested keys: không nhận owner/module/status từ client.
        $roots = array_unique(array_map(fn ($key) => explode('.', $key)[0], array_keys($this->rules())));
        $rules = ['data' => ['required', 'array:'.implode(',', $roots)]];
        foreach ($this->rules() as $key => $value) $rules['data.'.$key] = $value;
        return Validator::make(['data' => $data], $rules)->validate()['data'];
    }

    protected function result(array $facts, array $issues = []): array
    {
        // passed chỉ là vượt bộ kiểm tra mẫu. Đây không phải approval hay prediction AI.
        return ['facts' => $facts, 'issues' => array_values($issues),
            'scope' => 'Kiểm tra dữ liệu thực hành; không thay đổi chứng từ nghiệp vụ thật.'];
    }

    protected function moneyRule(): array
    {
        // Giới hạn để phép nhân tiền × lượng × basis points không overflow int64.
        return ['required', 'string', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/D'];
    }
}
