<?php

namespace Modules\Manufacturing\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Manufacturing: Tính thiếu hụt nguyên vật liệu theo BoM nháp.
 * Truy vết: MFG-MF-02; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chỉ BoM một cấp và lượng nguyên ở cùng UoM. Chưa reserve/consume vật tư, chưa tính yield/scrap; nhiều cấp phải kiểm tra DAG, version và nguồn tồn thật.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Tính thiếu hụt nguyên vật liệu theo BoM nháp'; }
    public function requirement(): string { return 'MFG-MF-02'; }

    public function rules(): array
    {
        return ['production_quantity'=>['required','integer','min:1','max:10000'],
         'components'=>['required','array','min:1','max:50'],'components.*'=>['required','array:ref,per_unit,available'],
         'components.*.ref'=>['required','string','max:40'],'components.*.per_unit'=>['required','integer','min:1','max:100000'],
         'components.*.available'=>['required','integer','min:0','max:1000000000']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "production_quantity": 10,
  "components": [
    {
      "ref": "MAT-A",
      "per_unit": 2,
      "available": 25
    },
    {
      "ref": "MAT-B",
      "per_unit": 1,
      "available": 10
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $requirements=[]; $issues=[]; $seen=[];
        foreach($data['components'] as $c){
            if(isset($seen[$c['ref']]))$issues[]='Thành phần trùng '.$c['ref']; $seen[$c['ref']]=true;
            $required=$c['per_unit']*$data['production_quantity'];$short=max(0,$required-$c['available']);
            $requirements[]=['ref'=>$c['ref'],'required'=>$required,'shortage'=>$short];
            if($short)$issues[]='Thiếu vật tư '.$c['ref'].': '.$short;
        }
        return $this->result(['materials'=>$requirements,'material_consumed'=>false],$issues);
    }
}
