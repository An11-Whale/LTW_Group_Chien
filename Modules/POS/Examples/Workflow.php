<?php

namespace Modules\POS\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU POS: Tính số tiền cần thu và tiền thừa.
 * Truy vết: POS-MF-02 / POS-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Không gọi cổng thanh toán hoặc in biên lai có giá trị. Production phải lấy giá server, chốt ca, xác minh callback và chống double-charge riêng.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Tính số tiền cần thu và tiền thừa'; }
    public function requirement(): string { return 'POS-MF-02 / POS-MF-03'; }

    public function rules(): array
    {
        return ['lines'=>['required','array','min:1','max:50'], 'lines.*'=>['required','array:quantity,unit_price'],
         'lines.*.quantity'=>['required','integer','min:1','max:1000'], 'lines.*.unit_price'=>$this->moneyRule(),
         'tendered'=>$this->moneyRule()];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "lines": [
    {
      "quantity": 2,
      "unit_price": "15.50"
    }
  ],
  "tendered": "50.00"
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $total = 0; foreach ($data['lines'] as $line) $total += $line['quantity'] * FixedPoint::minor($line['unit_price']);
        $cash = FixedPoint::minor($data['tendered']);
        return $this->result(['total'=>FixedPoint::display($total),'tendered'=>FixedPoint::display($cash),
            'change'=> $cash >= $total ? FixedPoint::display($cash-$total) : null,
            'charged_real_payment'=>false], $cash < $total ? ['Tiền đưa chưa đủ; không hoàn tất bán hàng.'] : []);
    }
}
