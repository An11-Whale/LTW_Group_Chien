<?php

namespace Modules\Studio\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Studio: Kiểm tra schema tùy biến bằng allowlist.
 * Truy vết: STD-MF-01 / STD-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Chỉ validator cho DSL có kiểu đơn giản. Chưa có compiler, model sinh schema, migration/backfill hoặc publish; không chạy code do người dùng/model tạo.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra schema tùy biến bằng allowlist'; }
    public function requirement(): string { return 'STD-MF-01 / STD-MF-03'; }

    public function rules(): array
    {
        return ['model_ref'=>['required','string','regex:/^[A-Za-z][A-Za-z0-9_]{0,39}$/D'],
         'fields'=>['required','array','min:1','max:30'],'fields.*'=>['required','array:name,type,required'],
         'fields.*.name'=>['required','string','regex:/^[a-z][a-z0-9_]{0,39}$/D'],
         'fields.*.type'=>['required','in:string,integer,boolean,date'],'fields.*.required'=>['required','boolean']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "model_ref": "SampleOrder",
  "fields": [
    {
      "name": "delivery_note",
      "type": "string",
      "required": false
    },
    {
      "name": "priority",
      "type": "integer",
      "required": true
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $seen=[];$issues=[];$reserved=['id','owner_id','is_super_admin','permissions','deleted_at'];
        foreach($data['fields'] as $field){
            if(isset($seen[$field['name']]))$issues[]='Trùng field '.$field['name'];$seen[$field['name']]=true;
            if(in_array($field['name'],$reserved,true))$issues[]='Không được ghi đè field hệ thống '.$field['name'];
        }
        // Không eval(), không sinh/thực thi PHP/SQL, không sửa schema runtime ở endpoint này.
        return $this->result(['model_ref'=>$data['model_ref'],'field_names'=>array_keys($seen),
            'schema_migrated'=>false],$issues);
    }
}
