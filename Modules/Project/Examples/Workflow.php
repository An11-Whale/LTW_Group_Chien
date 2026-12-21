<?php

namespace Modules\Project\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Project: Kiểm tra WBS dependency và thứ tự thực hiện.
 * Truy vết: PRJ-MF-02; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chưa tạo task thật hoặc auto-assign. SV phải thêm scope/ACL, dependency xuyên task, milestone, constraint và WBS model được huấn luyện theo bộ yêu cầu.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra WBS dependency và thứ tự thực hiện'; }
    public function requirement(): string { return 'PRJ-MF-02'; }

    public function rules(): array
    {
        return ['tasks'=>['required','array','min:1','max:50'], 'tasks.*'=>['required','array:id,hours,depends_on'],
         'tasks.*.id'=>['required','string','max:40'], 'tasks.*.hours'=>['required','integer','min:1','max:1000'],
         'tasks.*.depends_on'=>['present','array','max:20'],'tasks.*.depends_on.*'=>['required','string','max:40']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "tasks": [
    {
      "id": "A",
      "hours": 2,
      "depends_on": []
    },
    {
      "id": "B",
      "hours": 3,
      "depends_on": [
        "A"
      ]
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $ids = array_column($data['tasks'],'id'); $edges=[]; $hours=0;
        foreach($data['tasks'] as $task){$hours+=$task['hours'];foreach($task['depends_on'] as $dep)$edges[]=[$dep,$task['id']];}
        $graph=DependencyGraph::inspect($ids,$edges);
        // Topological order không phải lịch đã tối ưu hoặc thời gian hoàn thành thực tế.
        return $this->result(['topological_order'=>$graph['order'],'estimated_work_hours'=>$hours],$graph['issues']);
    }
}
