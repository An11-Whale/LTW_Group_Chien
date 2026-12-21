<?php

namespace Modules\EmailMarketing\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU EmailMarketing: Lọc audience theo consent và suppression.
 * Truy vết: EMK-MF-01 / EMK-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Dữ liệu email .invalid giả lập, tuyệt đối không gửi mail thật. Production phải query consent phía server và kiểm tra lại suppression ngay lúc job gửi, không tin checkbox từ client.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Lọc audience theo consent và suppression'; }
    public function requirement(): string { return 'EMK-MF-01 / EMK-MF-03'; }

    public function rules(): array
    {
        return ['recipients'=>['required','array','min:1','max:50'],'recipients.*'=>['required','array:email,consent'],
         'recipients.*.email'=>['required','string','email:rfc','max:200'],'recipients.*.consent'=>['required','boolean'],
         'suppressed'=>['present','array','max:50'],'suppressed.*'=>['required','string','email:rfc','max:200']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "recipients": [
    {
      "email": "allowed@example.invalid",
      "consent": true
    },
    {
      "email": "blocked@example.invalid",
      "consent": true
    }
  ],
  "suppressed": [
    "blocked@example.invalid"
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $blocked=array_fill_keys(array_map(fn($x)=>mb_strtolower(trim($x)),$data['suppressed']),true);$eligible=[];
        foreach($data['recipients'] as $r){$email=mb_strtolower(trim($r['email']));if($r['consent']&&!isset($blocked[$email]))$eligible[$email]=true;}
        // Dùng tập hợp để deduplicate; không gọi mail(), SMTP hoặc API provider trong mẫu.
        return $this->result(['eligible_emails'=>array_keys($eligible),'eligible_count'=>count($eligible),'emails_sent'=>0],
            $eligible?[]:['Không có người nhận đủ điều kiện.']);
    }
}
