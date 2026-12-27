<?php

namespace Modules\Knowledge\Http\Controllers;

use Modules\Knowledge\Http\Requests\StoreTopicRequest;
use Modules\Knowledge\Services\TopicService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class TopicController
{
    public function store(StoreTopicRequest $request, TopicService $topics): Response
    {
        try {
            $topics->create($request->user(), $request->validated());
        } catch (ConflictHttpException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            // Laravel không có trang lỗi 409 mặc định hướng dẫn người dùng gửi lại form.
            return response($e->getMessage(), 409, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        return redirect()->route('modules.knowledge.index')
            ->with('status', 'Đã tạo chủ đề.')
            ->header('Cache-Control', 'private, no-store');
    }
}
