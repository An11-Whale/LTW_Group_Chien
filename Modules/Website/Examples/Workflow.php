<?php

namespace Modules\Website\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Website: Kiểm tra slug và block nội dung nháp an toàn.
 * Truy vết: WEB-MF-01 / WEB-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: Blade luôn escape JSON/text. Chưa có public page, slug uniqueness, publish scheduler hoặc SEO index; production cần version/reviewer và sanitizer được kiểm chứng nếu cho phép HTML.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra slug và block nội dung nháp an toàn'; }
    public function requirement(): string { return 'WEB-MF-01 / WEB-MF-03'; }

    public function rules(): array
    {
        return ['slug'=>['required','string','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D','max:120'],
         'locale'=>['required','in:vi,en'],'blocks'=>['required','array','min:1','max:30'],
         'blocks.*'=>['required','array:type,text'],'blocks.*.type'=>['required','in:heading,paragraph'],
         'blocks.*.text'=>['required','string','max:4000']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "slug": "gioi-thieu",
  "locale": "vi",
  "blocks": [
    {
      "type": "heading",
      "text": "Giới thiệu"
    },
    {
      "type": "paragraph",
      "text": "Nội dung mẫu được biên tập."
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $issues=[];foreach($data['blocks'] as $block){
            // Allowlist plain-text blocks. Không viết bộ lọc XSS bằng vài regex rồi render raw HTML.
            if(str_contains($block['text'],'<')||str_contains($block['text'],'>'))$issues[]='Mẫu chỉ chấp nhận plain text, không nhận HTML.';
        }
        return $this->result(['path'=>'/'.$data['locale'].'/'.$data['slug'],'blocks'=>count($data['blocks']),
            'page_published'=>false],$issues);
    }
}
