<?php

namespace Modules\AI\Examples;

use App\Training\Workflow as BaseWorkflow;
use App\Training\FixedPoint;
use App\Training\DependencyGraph;

/**
 * BÀI MẪU AI: Kiểm tra cấu trúc citation và phiên bản nguồn.
 * Truy vết: AI-MF-03; xem ../REQUIREMENTS.md mục 11–13 trước khi mở rộng.
 *
 * 1. rules(): kiểu dữ liệu + whitelist; không nhận owner/status/module từ payload.
 * 2. sample(): fixture giả lập, không phải dữ liệu train hoặc bằng chứng nghiệp vụ thật.
 * 3. evaluate(): chỉ tính từ snapshot ĐÃ validate; không HTTP, không ghi chứng từ thật.
 * 4. Transaction/ACL/version/idempotency/queue ở app/Training, không lặp ở Blade.
 *
 * GIỚI HẠN: chunks/readable/current_version là fixture, KHÔNG phải ACL thật. Trong RAG production, server query chunk có quyền; UI không được gửi cờ readable để tự cấp quyền. API AI hiện có vẫn nằm ở luồng riêng.
 * KHÔNG gọi evaluate($request->all()) từ route. Luôn qua service/validator.
 */
final class Workflow extends BaseWorkflow
{
    public function title(): string { return 'Kiểm tra cấu trúc citation và phiên bản nguồn'; }
    public function requirement(): string { return 'AI-MF-03'; }

    public function rules(): array
    {
        return ['answer'=>['required','string','max:4000'], 'chunks'=>['required','array','min:1','max:20'],
         'chunks.*'=>['required','array:id,version,current_version,readable,content'],'chunks.*.id'=>['required','string','max:40'],
         'chunks.*.version'=>['required','integer','min:1'],'chunks.*.current_version'=>['required','integer','min:1'],
         'chunks.*.readable'=>['required','boolean'],'chunks.*.content'=>['required','string','max:4000'],
         'citations'=>['required','array','min:1','max:20'],'citations.*'=>['required','array:chunk_id,quote'],
         'citations.*.chunk_id'=>['required','string','max:40'],'citations.*.quote'=>['required','string','min:1','max:400']];
    }

    public function sample(): array
    {
        // JSON cùng schema với form để SV có thể thay dữ kiện và thử các nhánh lỗi.
        return json_decode(<<<'JSON'
{
  "answer": "Tài liệu mẫu nêu mức A là 12.",
  "chunks": [
    {
      "id": "CHUNK-A",
      "version": 2,
      "current_version": 2,
      "readable": true,
      "content": "Trong fixture, mức A là 12."
    }
  ],
  "citations": [
    {
      "chunk_id": "CHUNK-A",
      "quote": "mức A là 12"
    }
  ]
}
JSON, true, 20, JSON_THROW_ON_ERROR);
    }

    public function evaluate(array $data): array
    {
        $sources=[];$issues=[];foreach($data['chunks'] as $chunk){
            if(isset($sources[$chunk['id']]))$issues[]='Trùng chunk ID.';$sources[$chunk['id']]=$chunk;
        }
        foreach($data['citations'] as $citation){
            $chunk=$sources[$citation['chunk_id']]??null;
            if(!$chunk||!$chunk['readable']||$chunk['version']!==$chunk['current_version']){$issues[]='Citation thiếu quyền hoặc sai phiên bản.';continue;}
            if(trim($citation['quote'])===''||!str_contains($chunk['content'],$citation['quote']))$issues[]='Quote không tồn tại nguyên văn trong chunk.';
        }
        // Đây là guardrail cấu trúc, KHÔNG phải learned verifier hoặc chứng minh claim có căn cứ.
        // Không gọi LLM/API ngoài. SV phải train reranker + claim verifier theo AI-01/02.
        return $this->result(['citations'=>count($data['citations']),'semantic_verifier'=>'not_trained',
            'semantic_support'=>'chưa kiểm chứng','inference'=>'not_requested'],$issues);
    }
}
