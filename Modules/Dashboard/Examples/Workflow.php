<?php

namespace Modules\Dashboard\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Dashboard: Tính KPI từ dòng nguồn và xử lý mẫu số 0.
 * Truy vết: DASH-MF-01 / DASH-MF-02; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chưa query phân hệ khác, currency/filter/ACL dimension. SV phải định nghĩa KPI version và drill-down đối soát đúng nguồn; forecast/anomaly AI là task riêng.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Tính KPI từ dòng nguồn và xử lý mẫu số 0'; }
    public function requirement(): string { return 'DASH-MF-01 / DASH-MF-02'; }

    public function rules(): array
    {
        return ['rows'=>['required','array','min:1','max:50'],'rows.*'=>['required','array:revenue,cost,orders'],
         'rows.*.revenue'=>$this->moneyRule(),'rows.*.cost'=>$this->moneyRule(),
         'rows.*.orders'=>['required','integer','min:0','max:1000000']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "rows": [
    {
      "revenue": "200.00",
      "cost": "100.00",
      "orders": 2
    },
    {
      "revenue": "100.00",
      "cost": "60.00",
      "orders": 1
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $revenue=$cost=$orders=0;foreach($data['rows'] as $row){$revenue+=FixedPoint::minor($row['revenue']);$cost+=FixedPoint::minor($row['cost']);$orders+=$row['orders'];}
        $profit=$revenue-$cost;$margin=null;$issues=[];
        if($revenue===0)$issues[]='Mẫu số doanh thu bằng 0; margin là null, không giả là 0%.';
        else{$bp=intdiv(abs($profit)*10000+intdiv($revenue,2),$revenue);$margin=FixedPoint::display($profit<0?-$bp:$bp).'%';}
        // Tỷ lệ tổng = tổng tử / tổng mẫu, không cộng/trung bình giản đơn các tỷ lệ từng dòng.
        return $this->result(['revenue'=>FixedPoint::display($revenue),'cost'=>FixedPoint::display($cost),
            'profit'=>FixedPoint::display($profit),'orders'=>$orders,'margin'=>$margin],$issues);
    }
}
