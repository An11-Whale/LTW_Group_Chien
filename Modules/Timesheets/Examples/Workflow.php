<?php

namespace Modules\Timesheets\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Timesheets: Kiểm tra giờ công chồng lấn trong ngày.
 * Truy vết: TSH-MF-01 / TSH-MF-02; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chỉ một ngày UTC trong fixture. Chưa có timer thật, payroll, assignment ACL hay invoice; phải xử lý timezone/DST/qua ngày và kỳ khóa khi làm đầy đủ.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra giờ công chồng lấn trong ngày'; }
    public function requirement(): string { return 'TSH-MF-01 / TSH-MF-02'; }

    public function rules(): array
    {
        return ['date'=>['required','date_format:Y-m-d'], 'entries'=>['required','array','min:1','max:30'],
         'entries.*'=>['required','array:task_ref,start_minute,end_minute,billable'], 'entries.*.task_ref'=>['required','string','max:40'],
         'entries.*.start_minute'=>['required','integer','min:0','max:1439'], 'entries.*.end_minute'=>['required','integer','min:1','max:1440'],
         'entries.*.billable'=>['required','boolean']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "date": "2026-12-15",
  "entries": [
    {
      "task_ref": "TASK-A",
      "start_minute": 540,
      "end_minute": 600,
      "billable": true
    },
    {
      "task_ref": "TASK-B",
      "start_minute": 600,
      "end_minute": 660,
      "billable": false
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $entries = $data['entries']; usort($entries,fn($a,$b)=>$a['start_minute']<=>$b['start_minute']);
        $total = $billable = 0; $end = -1; $issues = [];
        foreach ($entries as $entry) {
            $duration = $entry['end_minute']-$entry['start_minute'];
            if ($duration <= 0) $issues[] = 'Khoảng giờ phải có end > start; mẫu không hỗ trợ qua ngày.';
            if ($entry['start_minute'] < $end) $issues[] = 'Giờ công bị chồng lấn.';
            $end = max($end,$entry['end_minute']); $total += max(0,$duration);
            if ($entry['billable']) $billable += max(0,$duration);
        }
        // [start,end): hai entry liền nhau được phép, không coi là overlap.
        return $this->result(['minutes'=>$total,'billable_minutes'=>$billable,'timezone'=>'UTC (mẫu)'], $issues);
    }
}
