<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes API responses smaller on the wire without changing their content:
 *
 *  1. JSON is encoded without escaping "/" or Unicode characters
 *     (an Arabic letter is 2 bytes instead of a 6-byte "ا" escape).
 *  2. The body is gzip-compressed when the client sends "Accept-Encoding: gzip"
 *     (mobile HTTP clients do this and decompress transparently), which
 *     typically shrinks JSON by 70–90%.
 *
 * Responses the client cannot decode are never compressed, and a response
 * that is already encoded (e.g. by the web server) is left alone.
 */
class CompactJsonResponse
{
    /** Bodies smaller than this are not worth compressing */
    private const MIN_COMPRESS_BYTES = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof JsonResponse) {
            $response->setEncodingOptions(
                $response->getEncodingOptions() | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }

        // Time spent inside PHP/Laravel (visible in Postman's Headers tab), so
        // server time can be told apart from network/TLS time
        if (defined('LARAVEL_START')) {
            $response->headers->set('Server-Timing', sprintf('app;dur=%.1f', (microtime(true) - LARAVEL_START) * 1000));
        }

        return $this->compress($request, $response);
    }

    private function compress(Request $request, Response $response): Response
    {
        $content = $response->getContent();

        if (
            !function_exists('gzencode')
            || $content === false
            || strlen($content) < self::MIN_COMPRESS_BYTES
            || $response->headers->has('Content-Encoding')
            || !str_contains(strtolower((string) $request->headers->get('Accept-Encoding')), 'gzip')
        ) {
            return $response;
        }

        $compressed = gzencode($content, 6);

        if ($compressed === false) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $response->setVary('Accept-Encoding', false);

        return $response;
    }
}
