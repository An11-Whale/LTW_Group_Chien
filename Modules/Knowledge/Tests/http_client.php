<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/bootstrap.php';
requireTestDatabase();
define('LOCAL', rtrim(config('app.url'), '/'));
if (!preg_match('~^http://127\.0\.0\.1:\d+$~D', LOCAL)) {
    throw new RuntimeException('Chỉ dùng app thử tại http://127.0.0.1:<port>');
}
const HOME = '/modules/knowledge', TOPIC = HOME.'/topics', ARTICLE = HOME.'/articles', FORM = ARTICLE.'/create';
function uuid(): string { return (string) Str::uuid(); }

final class Browser
{
    public CurlHandle $curl;
    private string $token = '';

    public function __construct(?string $email = null, ?string $password = null)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_COOKIEFILE=>'', CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_TIMEOUT=>15, CURLOPT_PROXY=>'']);
        if ($email) {
            $password ??= getenv('KNW_TEST_PASSWORD') ?: throw new RuntimeException('Cần KNW_TEST_PASSWORD trên DB thử.');
            $this->get('/login');
            [$status, , $url] = $this->post('/login', compact('email', 'password'));
            if ($status !== 302 || str_ends_with($url, '/login')) {
                throw new RuntimeException('Đăng nhập thử thất bại');
            }
            $this->get(HOME);
        }
    }

    public function get(string $path): array
    {
        curl_setopt_array($this->curl, [CURLOPT_URL=>LOCAL.$path, CURLOPT_HTTPGET=>true]);
        return $this->send();
    }

    public function prepare(string $path, array $fields, bool $csrf = true): void
    {
        if ($csrf) {
            $fields['_token'] = $this->token;
        }
        curl_setopt_array($this->curl, [CURLOPT_URL=>LOCAL.$path,
            CURLOPT_REFERER=>LOCAL.($path === ARTICLE ? FORM : HOME),
            CURLOPT_POSTFIELDS=>http_build_query($fields)]);
    }

    public function post(string $path, array $fields, bool $csrf = true): array
    {
        $this->prepare($path, $fields, $csrf);
        return $this->send();
    }

    public function json(string $path, array $fields, bool $upload = false): array
    {
        $fields['_token'] = $this->token;
        curl_setopt_array($this->curl, [
            CURLOPT_URL=>LOCAL.$path, CURLOPT_HTTPHEADER=>['Accept: application/json'],
            CURLOPT_POSTFIELDS=>$upload ? $fields : http_build_query($fields),
        ]);
        try {
            return $this->send();
        } finally {
            curl_setopt($this->curl, CURLOPT_HTTPHEADER, []);
        }
    }

    private function send(): array
    {
        $html = curl_exec($this->curl);
        if ($html === false) {
            throw new RuntimeException(curl_error($this->curl));
        }
        if (preg_match('/name="_token" value="([^"]+)"/', $html, $m)) {
            $this->token = $m[1];
        }
        return [curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE), $html, curl_getinfo($this->curl, CURLINFO_REDIRECT_URL)];
    }

    public function key(string $path): string
    {
        if (!preg_match('/name="idempotency_key" value="([^"]+)"/', $this->get($path)[1], $matches)) {
            throw new RuntimeException("Không thấy khóa tại $path");
        }
        return $matches[1];
    }
}

function snapshot(): array
{
    return array_map(fn ($t) => DB::table('knowledge_'.$t)->count(), ['topics','articles','article_versions','audits']);
}
