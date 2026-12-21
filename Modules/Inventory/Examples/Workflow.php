<?php

namespace Modules\Inventory\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Inventory: Kiểm tra khả dụng trước đề nghị đặt giữ.
 * Truy vết: WHS-MF-02; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Đây là kiểm tra snapshot, không phải reservation thực. Chưa có stock ledger/serial/backorder và chưa giải quyết tranh chấp tồn thật giữa hai đơn.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra khả dụng trước đề nghị đặt giữ'; }
    public function requirement(): string { return 'WHS-MF-02'; }

    public function rules(): array
    {
        return ['sku'=>['required','string','max:40'], 'on_hand'=>['required','integer','min:0','max:1000000'],
         'reserved'=>['required','integer','min:0','max:1000000'], 'requested'=>['required','integer','min:1','max:1000000']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "sku": "SKU-A",
  "on_hand": 10,
  "reserved": 5,
  "requested": 4
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $available = $data['on_hand'] - $data['reserved']; $issues = [];
        if ($available < 0) $issues[] = 'Snapshot đặt giữ vượt tồn.';
        if ($data['requested'] > $available) $issues[] = 'Không đủ lượng khả dụng để đặt giữ.';
        // KHÔNG cập nhật tồn bằng snapshot gửi từ client. Production cần transaction/lock balance.
        return $this->result(['available'=>$available,'requested'=>$data['requested'],
            'remaining_if_reserved'=>$available-$data['requested'],'stock_changed'=>false], $issues);
    }
}
