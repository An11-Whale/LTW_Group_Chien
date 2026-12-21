<?php

namespace Modules\Invoicing\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Invoicing: Đối chiếu tổng hóa đơn nhiều dòng.
 * Truy vết: BIL-MF-01 / BIL-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chưa phát hành hóa đơn, nhận OCR hoặc kết nối thuế. Production phải chốt currency, tax và rounding policy; quantity phân số cần kiểu fixed-point riêng.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Đối chiếu tổng hóa đơn nhiều dòng'; }
    public function requirement(): string { return 'BIL-MF-01 / BIL-MF-03'; }

    public function rules(): array
    {
        return [
         'lines'=>['required','array','min:1','max:50'], 'lines.*'=>['required','array:quantity,unit_price'],
         'lines.*.quantity'=>['required','integer','min:1','max:1000'], 'lines.*.unit_price'=>$this->moneyRule(),
         'tax_bps'=>['required','integer','min:0','max:10000'], 'declared_total'=>$this->moneyRule(),
        ];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "lines": [
    {
      "quantity": 2,
      "unit_price": "100.00"
    },
    {
      "quantity": 1,
      "unit_price": "50.00"
    }
  ],
  "tax_bps": 1000,
  "declared_total": "275.00"
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $subtotal = 0;
        foreach ($data['lines'] as $line) $subtotal += $line['quantity'] * FixedPoint::minor($line['unit_price']);
        // tax_bps là tham số minh họa được cung cấp, KHÔNG phải mức thuế mặc định của quốc gia.
        $tax = FixedPoint::basisPoints($subtotal, $data['tax_bps']); $total = $subtotal + $tax;
        $issues = $total === FixedPoint::minor($data['declared_total']) ? [] : ['Tổng khai báo lệch tổng tính lại.'];
        return $this->result(['subtotal'=>FixedPoint::display($subtotal), 'tax'=>FixedPoint::display($tax),
            'total'=>FixedPoint::display($total), 'rounding'=>'half-up, 2 decimals, chỉ cho mẫu'], $issues);
    }
}
