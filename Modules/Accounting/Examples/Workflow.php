<?php

namespace Modules\Accounting\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Accounting: Cân đối bút toán nháp.
 * Truy vết: ACC-MF-01; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chỉ kiểm tra cân đối. Chưa có chart of accounts, khóa kỳ, người duyệt hoặc ledger posting; không cấp số bút toán từ kết quả này.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Cân đối bút toán nháp'; }
    public function requirement(): string { return 'ACC-MF-01'; }

    public function rules(): array
    {
        return [
         'lines' => ['required','array','min:2','max:50'],
         'lines.*' => ['required','array:account,debit,credit'],
         'lines.*.account' => ['required','string','max:40'],
         'lines.*.debit' => $this->moneyRule(), 'lines.*.credit' => $this->moneyRule(),
        ];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "lines": [
    {
      "account": "DEMO-CASH",
      "debit": "200.00",
      "credit": "0.00"
    },
    {
      "account": "DEMO-REVENUE",
      "debit": "0.00",
      "credit": "200.00"
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $debit = $credit = 0; $issues = [];
        foreach ($data['lines'] as $index => $line) {
            $d = FixedPoint::minor($line['debit']); $c = FixedPoint::minor($line['credit']);
            // Một dòng chỉ được có một phía dương. Không tự chọn tài khoản từ AI.
            if (($d > 0) === ($c > 0)) $issues[] = 'Dòng '.($index + 1).' phải có đúng một phía Nợ/Có dương.';
            $debit += $d; $credit += $c;
        }
        if ($debit !== $credit) $issues[] = 'Tổng Nợ khác tổng Có; không được ghi sổ.';
        return $this->result(['debit'=>FixedPoint::display($debit), 'credit'=>FixedPoint::display($credit),
            'difference'=>FixedPoint::display($debit-$credit)], $issues);
    }
}
