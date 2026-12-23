<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser security headers for every web response, including the
 * public business pages. A header a controller already set wins.
 */
class AddSecurityHeaders
{
    /**
     * @var array<string, string>
     */
    private const array HEADERS = [
        // Stop browsers guessing a content type, e.g. running an upload as a script.
        'X-Content-Type-Options' => 'nosniff',
        // Only Ledgerly itself may frame its pages: the Puck editor previews
        // pages in a same-origin iframe, so DENY would break it.
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        // Passkeys (publickey-credentials-*) are left allowed on purpose.
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $this->apply($request, $next($request));
    }

    public function apply(Request $request, Response $response): Response
    {
        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Only over HTTPS in production, so local http:// development and
        // preview hosts never get pinned to HTTPS by the browser.
        if ($request->isSecure() && app()->isProduction() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
