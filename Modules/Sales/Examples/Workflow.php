<?php

namespace Modules\Sales\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Sales: Tính báo giá có chiết khấu và hiệu lực.
 * Truy vết: SAL-MF-01; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Giá trong mẫu là dữ liệu bài tập. Production lấy bảng giá/permission duyệt chiết khấu phía server, snapshot quote version; chưa confirm order hoặc reserve stock.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Tính báo giá có chiết khấu và hiệu lực'; }
    public function requirement(): string { return 'SAL-MF-01'; }

    public function rules(): array
    {
        return [
         'valid_from'=>['required','date_format:Y-m-d'], 'valid_until'=>['required','date_format:Y-m-d'],
         'lines'=>['required','array','min:1','max:50'], 'lines.*'=>['required','array:quantity,unit_price,discount_bps'],
         'lines.*.quantity'=>['required','integer','min:1','max:1000'], 'lines.*.unit_price'=>$this->moneyRule(),
         'lines.*.discount_bps'=>['required','integer','min:0','max:10000'],
        ];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "valid_from": "2026-12-15",
  "valid_until": "2026-12-31",
  "lines": [
    {
      "quantity": 2,
      "unit_price": "100.00",
      "discount_bps": 500
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $gross = $discount = 0;
        foreach ($data['lines'] as $line) {
            $amount = $line['quantity'] * FixedPoint::minor($line['unit_price']);
            $gross += $amount; $discount += FixedPoint::basisPoints($amount, $line['discount_bps']);
        }
        // Chỉ so ngày trên snapshot, không âm thầm đổi giá/hiệu lực theo thời gian worker chạy.
        $issues = $data['valid_until'] < $data['valid_from'] ? ['Ngày hết hiệu lực trước ngày bắt đầu.'] : [];
        return $this->result(['gross'=>FixedPoint::display($gross),'discount'=>FixedPoint::display($discount),
            'net'=>FixedPoint::display($gross-$discount)], $issues);
    }
}
