<?php

namespace Modules\Documents\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Documents: Kiểm tra cây thư mục trước đề nghị di chuyển.
 * Truy vết: DOC-MF-01; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Không di chuyển file thật hoặc đổi ACL. Production phải kiểm tra quyền nguồn/đích và inheritance, khóa cây phù hợp để hai move đồng thời không tạo cycle.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra cây thư mục trước đề nghị di chuyển'; }
    public function requirement(): string { return 'DOC-MF-01'; }

    public function rules(): array
    {
        return ['folders'=>['required','array','min:1','max:50'], 'folders.*'=>['required','array:id,parent_id'],
         'folders.*.id'=>['required','string','max:40'],'folders.*.parent_id'=>['present','nullable','string','max:40']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "folders": [
    {
      "id": "root",
      "parent_id": null
    },
    {
      "id": "research",
      "parent_id": "root"
    },
    {
      "id": "papers",
      "parent_id": "research"
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $ids=array_column($data['folders'],'id');$edges=[];
        foreach($data['folders'] as $folder)if($folder['parent_id']!==null)$edges[]=[$folder['parent_id'],$folder['id']];
        $graph=DependencyGraph::inspect($ids,$edges);
        return $this->result(['folder_count'=>count($ids),'parent_first_order'=>$graph['order'],
            'files_moved'=>false],$graph['issues']);
    }
}
