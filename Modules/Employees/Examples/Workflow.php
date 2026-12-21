<?php

namespace Modules\Employees\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Employees: Kiểm tra checklist tiếp nhận nhân viên.
 * Truy vết: HR-MF-01; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Mã EMP/MGR giả lập; không chứa CV/PII thật. Checklist required_codes là policy fixture; production lấy policy và người quản lý từ server, không tự cấp tài khoản.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra checklist tiếp nhận nhân viên'; }
    public function requirement(): string { return 'HR-MF-01'; }

    public function rules(): array
    {
        return ['employee_ref'=>['required','string','max:40'],'manager_ref'=>['required','string','max:40'],
         'required_codes'=>['required','array','min:1','max:20'],'required_codes.*'=>['required','string','max:40'],
         'checklist'=>['required','array','min:1','max:20'],'checklist.*'=>['required','array:code,done'],
         'checklist.*.code'=>['required','string','max:40'],'checklist.*.done'=>['required','boolean']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "employee_ref": "EMP-DEMO",
  "manager_ref": "MGR-DEMO",
  "required_codes": [
    "PROFILE",
    "ACCESS-REVIEW"
  ],
  "checklist": [
    {
      "code": "PROFILE",
      "done": true
    },
    {
      "code": "ACCESS-REVIEW",
      "done": true
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $done = []; $issues = [];
        foreach ($data['checklist'] as $item) {
            if (array_key_exists($item['code'],$done)) $issues[] = 'Checklist trùng mã '.$item['code'];
            $done[$item['code']] = (bool)$item['done'];
        }
        foreach ($data['required_codes'] as $code) if (!($done[$code] ?? false)) $issues[] = 'Chưa hoàn tất '.$code;
        return $this->result(['employee_ref'=>$data['employee_ref'],'required_count'=>count($data['required_codes']),
            'checklist_ready'=>!$issues,'account_provisioned'=>false], $issues);
    }
}
