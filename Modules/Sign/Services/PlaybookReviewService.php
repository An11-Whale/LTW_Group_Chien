<?php

namespace Modules\Sign\Services;

use Illuminate\Support\Facades\Process;

class PlaybookReviewService
{
    public function analyze(array $payload): array
    {
        $script = base_path('Modules/Sign/AI/PlaybookReview/inference.py');
        if (! file_exists($script)) {
            return $this->modelDownResponse('inference.py not found');
        }

        $python = $this->resolvePythonBinary();
        $jsonInput = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $code = 'import json, sys; sys.path.insert(0, r\''.dirname($script).'\'); '
            .'from inference import predict; '
            .'payload = json.loads(sys.stdin.read()); '
            .'print(json.dumps(predict(payload), ensure_ascii=False))';

        try {
            $result = Process::timeout(15)->input($jsonInput)->run([$python, '-c', $code]);
            if (! $result->successful()) {
                return $this->modelDownResponse(trim($result->errorOutput()) ?: 'Model process failed');
            }
            $decoded = json_decode(trim($result->output()), true);

            return is_array($decoded) ? $decoded : $this->modelDownResponse('Invalid JSON output');
        } catch (\Throwable $e) {
            return $this->modelDownResponse($e->getMessage());
        }
    }

    private function resolvePythonBinary(): string
    {
        $candidates = [
            base_path('Modules/Sign/AI/PlaybookReview/.venv/Scripts/python.exe'),
            base_path('Modules/Sign/AI/PlaybookReview/.venv/bin/python'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return DIRECTORY_SEPARATOR === '\\' ? 'python' : 'python3';
    }

    private function modelDownResponse(string $reason): array
    {
        return [
            'status' => 'model_down',
            'predicted_label' => 'insufficient-context',
            'confidence' => 0.0,
            'abstained' => true,
            'rationale' => 'AI service unavailable: '.$reason,
            'model_version' => 'unavailable',
            'schema_version' => '1.0.0',
        ];
    }
}
