<?php

namespace Modules\Sign\Tests;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class SignTestHelper
{
    private int $assertions = 0;

    public function __construct(
        private readonly Kernel $kernel,
    ) {
    }

    public function check(bool $condition, string $label): void
    {
        if (! $condition) {
            throw new RuntimeException('FAIL: '.$label);
        }

        $this->assertions++;
        echo 'PASS: '.$label.PHP_EOL;
    }

    public function assertionCount(): int
    {
        return $this->assertions;
    }

    public function apiRequest(
        ?User $user,
        string $method,
        string $uri,
        array $parameters = [],
        array $files = [],
        array $headers = [],
        ?string $rawContent = null,
    ): array {
        Auth::forgetGuards();

        $server = [
            'HTTP_ACCEPT' => 'application/json',
        ];

        foreach ($headers as $key => $value) {
            $normalized = 'HTTP_'.strtoupper(str_replace('-', '_', $key));
            $server[$normalized] = $value;
        }

        if ($user !== null) {
            if (Schema::hasTable('personal_access_tokens')) {
                $token = $user->createToken('sign-test-token')->plainTextToken;
                $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
            } else {
                Sanctum::actingAs($user, ['*']);
            }
        }

        $request = Request::create(
            uri: 'http://localhost'.$uri,
            method: $method,
            parameters: $parameters,
            cookies: [],
            files: $files,
            server: $server,
            content: $rawContent,
        );

        /** @var Response $response */
        $response = $this->kernel->handle($request);
        $this->kernel->terminate($request, $response);

        $decoded = json_decode($response->getContent(), true);

        return [
            'status' => $response->getStatusCode(),
            'body' => is_array($decoded) ? $decoded : ['raw' => $response->getContent()],
            'raw' => $response->getContent(),
        ];
    }

    public function createTempUploadedFile(string $filename, string $content, string $mime = 'application/pdf'): array
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'sign_test_');
        if ($tmpPath === false) {
            throw new RuntimeException('Unable to create temporary test file.');
        }

        file_put_contents($tmpPath, $content);

        $uploadedFile = new UploadedFile(
            path: $tmpPath,
            originalName: $filename,
            mimeType: $mime,
            error: UPLOAD_ERR_OK,
            test: true,
        );

        return [
            'file' => $uploadedFile,
            'tmp_path' => $tmpPath,
            'sha256' => hash('sha256', $content),
        ];
    }
}
