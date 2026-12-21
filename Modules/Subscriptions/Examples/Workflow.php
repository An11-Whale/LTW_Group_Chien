<?php

namespace Modules\Subscriptions\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Subscriptions: Kiểm tra khóa kỳ lập phí định kỳ.
 * Truy vết: SUB-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chưa lập recurring invoice hay thu phí. Snapshot existing_periods không thay unique index; SV phải thêm hiệu lực gói, grace window và proration theo policy.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra khóa kỳ lập phí định kỳ'; }
    public function requirement(): string { return 'SUB-MF-03'; }

    public function rules(): array
    {
        return ['subscription_ref'=>['required','string','max:40'], 'period_start'=>['required','date_format:Y-m-d'],
         'period_end'=>['required','date_format:Y-m-d'], 'amount'=>$this->moneyRule(),
         'existing_periods'=>['present','array','max:50'], 'existing_periods.*'=>['required','string','regex:/^\d{4}-\d{2}-\d{2}\/\d{4}-\d{2}-\d{2}$/D']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "subscription_ref": "SUB-DEMO",
  "period_start": "2026-12-01",
  "period_end": "2026-12-31",
  "amount": "100.00",
  "existing_periods": []
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $period = $data['period_start'].'/'.$data['period_end']; $issues = [];
        if ($data['period_end'] < $data['period_start']) $issues[] = 'Kỳ phí đảo ngược.';
        if (in_array($period, $data['existing_periods'], true)) $issues[] = 'Kỳ đã có hóa đơn: không lập lặp.';
        // Hash là gợi ý business key, không thay unique index trên subscription + period thật.
        return $this->result(['period'=>$period,'billing_key'=>hash('sha256',$data['subscription_ref'].'|'.$period),
            'amount'=>$data['amount'],'invoice_created'=>false], $issues);
    }
}
