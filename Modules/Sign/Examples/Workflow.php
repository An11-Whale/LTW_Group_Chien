<?php

namespace Modules\Sign\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Sign: Kiểm tra thứ tự tuyến ký và hash hồ sơ mẫu.
 * Truy vết: SIG-MF-01 / SIG-MF-04; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Không tạo chữ ký thật, invitation token hoặc chứng thư. Chưa xác minh hash của file upload; production phải lấy hash/file immutable từ server và identity từ nhà cung cấp đã duyệt.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra thứ tự tuyến ký và hash hồ sơ mẫu'; }
    public function requirement(): string { return 'SIG-MF-01 / SIG-MF-04'; }

    public function rules(): array
    {
        return ['document_sha256'=>['required','string','regex:/^[a-f0-9]{64}$/D'],
         'recipients'=>['required','array','min:1','max:20'],'recipients.*'=>['required','array:ref,order,decision'],
         'recipients.*.ref'=>['required','string','max:40'],'recipients.*.order'=>['required','integer','min:1','max:20'],
         'recipients.*.decision'=>['required','in:pending,signed,rejected']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "document_sha256": "aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa",
  "recipients": [
    {
      "ref": "SIGNER-A",
      "order": 1,
      "decision": "signed"
    },
    {
      "ref": "SIGNER-B",
      "order": 2,
      "decision": "pending"
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $items=$data['recipients'];usort($items,fn($a,$b)=>$a['order']<=>$b['order']);$orders=[];$refs=[];$blocked=false;$issues=[];
        foreach($items as $item){
            if(isset($orders[$item['order']])||isset($refs[$item['ref']]))$issues[]='Trùng thứ tự hoặc người ký.';
            $orders[$item['order']]=true;$refs[$item['ref']]=true;
            if($blocked&&$item['decision']==='signed')$issues[]='Ghi nhận ký trước người đứng trước trong tuyến.';
            if($item['decision']!=='signed')$blocked=true;
            if($item['decision']==='rejected')$issues[]='Có người từ chối; không được coi tuyến hoàn tất.';
        }
        // decision do fixture cung cấp KHÔNG phải chữ ký, xác thực danh tính hay bằng chứng pháp lý.
        return $this->result(['recipients'=>count($items),'document_sha256'=>$data['document_sha256'],
            'cryptographic_verification'=>'not_implemented','real_signature_created'=>false],$issues);
    }
}
