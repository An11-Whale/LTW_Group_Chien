<?php

namespace Modules\Purchase\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Purchase: Đối chiếu đặt–nhận–hóa đơn (3-way).
 * Truy vết: PUR-MF-04; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chưa đọc PO/receipt/invoice thật, chưa tự duyệt thanh toán. Production cần nguồn server, UoM/currency, partial receipt và tolerance được xác nhận.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Đối chiếu đặt–nhận–hóa đơn (3-way)'; }
    public function requirement(): string { return 'PUR-MF-04'; }

    public function rules(): array
    {
        return ['item_ref'=>['required','string','max:40'],
         'ordered'=>['required','integer','min:1','max:10000'], 'received'=>['required','integer','min:0','max:10000'],
         'billed'=>['required','integer','min:0','max:10000'], 'unit_price'=>$this->moneyRule()];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "item_ref": "SKU-A",
  "ordered": 10,
  "received": 6,
  "billed": 6,
  "unit_price": "50.00"
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $issues = [];
        if ($data['received'] > $data['ordered']) $issues[] = 'Nhận vượt đặt: cần xử lý ngoại lệ theo policy.';
        if ($data['billed'] > $data['received']) $issues[] = 'Lượng hóa đơn vượt lượng đã nhận.';
        // Zero-tolerance ở đây chỉ là fixture. Không tự suy tolerance doanh nghiệp.
        return $this->result(['unreceived'=>$data['ordered']-$data['received'],
            'received_not_billed'=>$data['received']-$data['billed'],
            'billed_amount'=>FixedPoint::display($data['billed']*FixedPoint::minor($data['unit_price']))], $issues);
    }
}
