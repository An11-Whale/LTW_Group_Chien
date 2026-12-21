<?php

namespace Modules\Discuss\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Discuss: Xác định mention hợp lệ trong một thread mẫu.
 * Truy vết: DSC-MF-04; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: members là fixture; production kiểm tra channel membership server, kiểm tra lại trước notification job và không tự tạo task từ mention.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Xác định mention hợp lệ trong một thread mẫu'; }
    public function requirement(): string { return 'DSC-MF-04'; }

    public function rules(): array
    {
        return ['message'=>['required','string','max:4000'],'members'=>['required','array','min:1','max:50'],
         'members.*'=>['required','string','regex:/^[A-Za-z][A-Za-z0-9_-]{0,39}$/D']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "message": "Nhờ @{alice} review bản nháp.",
  "members": [
    "alice",
    "bob"
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        preg_match_all('/@\{([A-Za-z][A-Za-z0-9_-]{0,39})\}/',$data['message'],$m);
        $mentions=array_values(array_unique($m[1]));$unknown=array_values(array_diff($mentions,$data['members']));
        // Không dùng raw HTML để render message hoặc tự coi mention là cam kết nhận task.
        return $this->result(['valid_mentions'=>array_values(array_intersect($mentions,$data['members'])),
            'unknown_mentions'=>$unknown,'notifications_sent'=>false],$unknown?['Mention ngoài thành viên của snapshot; không gửi thông báo.']:[]);
    }
}
