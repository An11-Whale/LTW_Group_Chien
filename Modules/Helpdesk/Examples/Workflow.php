<?php

namespace Modules\Helpdesk\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Helpdesk: Tính deadline SLA theo đồng hồ elapsed đã khai báo.
 * Truy vết: HLP-MF-04; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: target_minutes là policy fixture, không đoán theo cảm xúc ticket. Chưa dùng lịch làm việc, SLA pause hoặc gửi escalation; snapshot cố định giúp test tái lập.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Tính deadline SLA theo đồng hồ elapsed đã khai báo'; }
    public function requirement(): string { return 'HLP-MF-04'; }

    public function rules(): array
    {
        return ['received_at'=>['required','date_format:Y-m-d\TH:i:sP'], 'snapshot_at'=>['required','date_format:Y-m-d\TH:i:sP'],
         'clock_type'=>['required','in:elapsed'], 'target_minutes'=>['required','integer','min:1','max:10080']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "received_at": "2026-12-15T09:00:00+00:00",
  "snapshot_at": "2026-12-15T09:30:00+00:00",
  "clock_type": "elapsed",
  "target_minutes": 60
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $received=\Carbon\CarbonImmutable::parse($data['received_at']);$snapshot=\Carbon\CarbonImmutable::parse($data['snapshot_at']);
        $deadline=$received->addMinutes($data['target_minutes']);$remaining=(int)$snapshot->diffInSeconds($deadline,false);$issues=[];
        if($snapshot->lt($received))$issues[]='Snapshot trước lúc nhận ticket.';
        if($remaining<0)$issues[]='SLA elapsed đã quá hạn trong snapshot này.';
        // Không tự cộng giờ hành chính: business-calendar, pause/resume là bài khác cần policy.
        return $this->result(['deadline'=>$deadline->toIso8601String(),'remaining_seconds'=>$remaining,
            'clock_type'=>'elapsed','notification_sent'=>false],$issues);
    }
}
