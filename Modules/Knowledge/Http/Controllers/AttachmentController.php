<?php

namespace Modules\Knowledge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Services\AttachmentService;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

final class AttachmentController
{
    public function __construct(private AttachmentService $sources) {}

    private function fields(Request $request, array $rules, array $messages = []): array
    {
        abort_if($this->sources->problem($request->user()) !== null, 403);
        if (array_diff(array_keys($request->all()), array_keys($rules), ['_token'])) {
            throw ValidationException::withMessages(['form'=>'Yêu cầu chứa thông tin tệp không được phép.']);
        }

        return $request->validate($rules, $messages);
    }

    public function store(Request $request): Response
    {
        $data = $this->fields($request, [
            'idempotency_key'=>'required|uuid',
            'file'=>'required|file|max:1024',
            'attachment_id'=>'required_with:base|nullable|integer|min:1',
            'base'=>'required_with:attachment_id|nullable|integer|min:1',
        ], ['file.*'=>'Chọn một tệp hợp lệ, dung lượng tối đa 1 MiB.']);
        $result = $this->sources->upload($request->user(), $data['file'], $data['idempotency_key'],
            $data['attachment_id'] ?? null, $data['base'] ?? null);

        return response()->json($result, 200, ['Cache-Control'=>'private, no-store']);
    }

    public function download(Request $request, int $version): Response
    {
        $file = $this->sources->read($request->user(), $version);
        return response($file->payload, 200, [
            'Content-Type'=>'application/octet-stream',
            'Content-Disposition'=>HeaderUtils::makeDisposition('attachment', $file->filename, 'attachment-'.$version),
            'X-Content-Type-Options'=>'nosniff',
            'Cache-Control'=>'private, no-store',
            'Content-Security-Policy'=>"default-src 'none'; sandbox",
        ]);
    }

    public function revoke(Request $request, int $attachment): Response
    {
        $data = $this->fields($request, [
            'reason'=>['required','string','max:200','not_regex:/\x00/'],
            'idempotency_key'=>'required|uuid',
        ]);
        $this->sources->revoke($request->user(), $attachment, $data['reason'], strtolower($data['idempotency_key']));

        return response()->noContent();
    }
}
