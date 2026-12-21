<?php

namespace App\Training;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chỉ cho vùng học tập: không cache hồ sơ riêng, không tải JS/CDN hoặc gửi fetch
 * sang origin ngoài. Server vẫn phải có ACL; CSP không thay kiểm tra quyền/mạng.
 */
final class ProtectExamples
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy',
            "default-src 'self'; script-src 'self'; style-src 'self'; connect-src 'self'; ".
            "img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
        return $response;
    }
}
