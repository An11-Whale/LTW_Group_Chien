<?php

namespace Modules\Knowledge\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU Knowledge: Kiểm tra tham chiếu bài tri thức theo phiên bản.
 * Truy vết: KNW-MF-02 / KNW-MF-05; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: sources/published là dữ liệu giả lập, không phải quyền hoặc trạng thái đáng tin từ client. Production query Knowledge source có ACL và immutable version phía server.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra tham chiếu bài tri thức theo phiên bản'; }
    public function requirement(): string { return 'KNW-MF-02 / KNW-MF-05'; }

    public function rules(): array
    {
        return ['article_title'=>['required','string','max:150'], 'references'=>['present','array','max:30'],
         'references.*'=>['required','string','max:40'], 'sources'=>['present','array','max:30'],
         'sources.*'=>['required','array:ref,version,current_version,published'], 'sources.*.ref'=>['required','string','max:40'],
         'sources.*.version'=>['required','integer','min:1'],'sources.*.current_version'=>['required','integer','min:1'],
         'sources.*.published'=>['required','boolean']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "article_title": "Hướng dẫn mẫu",
  "references": [
    "POLICY-A"
  ],
  "sources": [
    {
      "ref": "POLICY-A",
      "version": 2,
      "current_version": 2,
      "published": true
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $sources=[];$issues=[];
        foreach($data['sources'] as $source){if(isset($sources[$source['ref']]))$issues[]='Nguồn trùng ref.';$sources[$source['ref']]=$source;}
        foreach($data['references'] as $ref){
            $s=$sources[$ref]??null;
            if(!$s||!$s['published']||$s['version']!==$s['current_version'])$issues[]='Nguồn thiếu/chưa công bố/cũ: '.$ref;
        }
        // Kiểm tra cấu trúc link không chứng minh nội dung bài đúng; AI/task review là bước riêng.
        return $this->result(['references'=>count($data['references']),'article_published'=>false],$issues);
    }
}
