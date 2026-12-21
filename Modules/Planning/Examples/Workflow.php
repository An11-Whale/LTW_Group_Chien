<?php

namespace Modules\Planning\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Planning: Kiểm tra ca, khả dụng và xung đột nguồn lực.
 * Truy vết: PLN-MF-02 / PLN-MF-04; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Availability trong mẫu là fixture. Production phải đọc lịch nghỉ/chứng chỉ từ server và lock resource khi publish; kiểm tra mẫu không giữ chỗ hoặc chứng minh bài toán tối ưu lịch đã giải xong.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra ca, khả dụng và xung đột nguồn lực'; }
    public function requirement(): string { return 'PLN-MF-02 / PLN-MF-04'; }

    public function rules(): array
    {
        return ['shifts'=>['required','array','min:1','max:30'],
         'shifts.*'=>['required','array:resource,date,start,end,available_start,available_end'],
         'shifts.*.resource'=>['required','string','max:40'],'shifts.*.date'=>['required','date_format:Y-m-d'],
         'shifts.*.start'=>['required','integer','min:0','max:1439'],'shifts.*.end'=>['required','integer','min:1','max:1440'],
         'shifts.*.available_start'=>['required','integer','min:0','max:1439'],'shifts.*.available_end'=>['required','integer','min:1','max:1440']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "shifts": [
    {
      "resource": "RES-A",
      "date": "2026-12-15",
      "start": 540,
      "end": 600,
      "available_start": 480,
      "available_end": 1020
    },
    {
      "resource": "RES-A",
      "date": "2026-12-15",
      "start": 600,
      "end": 660,
      "available_start": 480,
      "available_end": 1020
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $groups = []; $issues = [];
        foreach ($data['shifts'] as $s) {
            if ($s['end'] <= $s['start'] || $s['start'] < $s['available_start'] || $s['end'] > $s['available_end']) $issues[] = 'Ca không nằm trong khoảng khả dụng hợp lệ.';
            $groups[$s['resource'].'/'.$s['date']][] = $s;
        }
        foreach ($groups as $key=>$shifts) {
            usort($shifts,fn($a,$b)=>$a['start']<=>$b['start']); $end=-1;
            foreach ($shifts as $shift) { if($shift['start']<$end)$issues[]='Ca trùng nguồn lực '.$key; $end=max($end,$shift['end']); }
        }
        return $this->result(['shifts'=>count($data['shifts']),'resource_days'=>count($groups),
            'schedule_published'=>false,'timezone'=>'UTC (mẫu)'], $issues);
    }
}
