<?php

namespace Modules\Ecommerce\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Ecommerce: Đối chiếu giỏ và snapshot giá trước checkout.
 * Truy vết: ECM-MF-02; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Giá/tồn đều là fixture. Production phải lấy current_price/available từ service tin cậy và reserve atomically; không chấp nhận giá/tổng từ browser để charge.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Đối chiếu giỏ và snapshot giá trước checkout'; }
    public function requirement(): string { return 'ECM-MF-02'; }

    public function rules(): array
    {
        return ['lines'=>['required','array','min:1','max:30'],'lines.*'=>['required','array:sku,quantity,available,cart_price,current_price'],
         'lines.*.sku'=>['required','string','max:40'],'lines.*.quantity'=>['required','integer','min:1','max:1000'],
         'lines.*.available'=>['required','integer','min:0','max:1000000'],
         'lines.*.cart_price'=>$this->moneyRule(),'lines.*.current_price'=>$this->moneyRule()];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "lines": [
    {
      "sku": "SKU-A",
      "quantity": 2,
      "available": 5,
      "cart_price": "25.00",
      "current_price": "25.00"
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $total=0;$issues=[];$seen=[];
        foreach($data['lines'] as $line){
            if(isset($seen[$line['sku']]))$issues[]='SKU trùng: cần gộp lượng trước kiểm tra tồn.';$seen[$line['sku']]=true;
            if($line['quantity']>$line['available'])$issues[]='Thiếu tồn '.$line['sku'];
            if(FixedPoint::minor($line['cart_price'])!==FixedPoint::minor($line['current_price']))$issues[]='Giá đổi: phải xác nhận lại '.$line['sku'];
            $total+=$line['quantity']*FixedPoint::minor($line['current_price']);
        }
        return $this->result(['current_total'=>FixedPoint::display($total),'order_created'=>false,'payment_charged'=>false],$issues);
    }
}
