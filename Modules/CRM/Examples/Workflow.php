<?php

namespace Modules\CRM\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU CRM: Kiểm tra lead trùng theo email chuẩn hóa.
 * Truy vết: CRM-MF-01 / CRM-MF-05; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Danh sách existing là snapshot giả lập. Production phải query lead có quyền từ server; không nhận toàn bộ lead database từ client hoặc tự merge theo email dùng chung.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra lead trùng theo email chuẩn hóa'; }
    public function requirement(): string { return 'CRM-MF-01 / CRM-MF-05'; }

    public function rules(): array
    {
        return [
         'email'=>['required','string','email:rfc','max:200'], 'company'=>['required','string','max:120'],
         'existing'=>['present','array','max:50'], 'existing.*'=>['required','array:ref,email'],
         'existing.*.ref'=>['required','string','max:40'], 'existing.*.email'=>['required','string','email:rfc','max:200'],
        ];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "email": "new@example.invalid",
  "company": "Công ty mẫu",
  "existing": [
    {
      "ref": "LEAD-01",
      "email": "other@example.invalid"
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $email = mb_strtolower(trim($data['email'])); $matches = [];
        foreach ($data['existing'] as $lead) if (mb_strtolower(trim($lead['email'])) === $email) $matches[] = $lead['ref'];
        // Exact match là baseline deterministic, không phải model duplicate detection đã học.
        return $this->result(['normalized_email'=>$email, 'candidate_refs'=>$matches],
            $matches ? ['Có email trùng; cần người dùng review, không tự merge/xóa lead.'] : []);
    }
}
