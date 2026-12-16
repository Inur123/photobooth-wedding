<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();
        $nonce = Vite::cspNonce();
        $response = $next($request);
        $host = config('broadcasting.connections.reverb.options.host');
        $host = is_string($host) && $host !== '' ? $host : $request->getHost();
        $port = config('broadcasting.connections.reverb.options.port');
        $port = is_numeric($port) ? (int) $port : 443;
        $socketOrigin = "wss://{$host}:{$port}";
        $private = $request->routeIs('event.owner*', 'event.gallery') || $request->user() || $request->session()->has('event_owner');
        if ($private) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        $devOrigins = '';
        if (app()->environment('local', 'testing')) {
            $devOrigins = ' http://localhost:* http://127.0.0.1:* ws://localhost:* ws://127.0.0.1:*';
        }

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', $request->routeIs('event.owner') ? 'no-referrer' : 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(self)');
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'{$devOrigins}; script-src 'self' 'nonce-{$nonce}' https://challenges.cloudflare.com{$devOrigins}; frame-src 'self' https://challenges.cloudflare.com; worker-src 'self' blob:; style-src 'self' 'unsafe-inline'{$devOrigins}; img-src 'self' data: blob:{$devOrigins}; media-src 'self' blob:{$devOrigins}; font-src 'self' data:{$devOrigins}; connect-src 'self' {$socketOrigin} https://challenges.cloudflare.com{$devOrigins}; object-src 'none'; base-uri 'self'; frame-ancestors 'none'"
        );

        return $response;
    }
}
