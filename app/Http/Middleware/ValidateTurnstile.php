<?php

namespace App\Http\Middleware;

use App\Rules\TurnstileRule;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

class ValidateTurnstile
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secretKey = Config::string('services.turnstile.secret_key');

        if ($secretKey === '') {
            return $next($request);
        }

        if ($request->isMethod('POST') && $request->is('login', 'register', 'forgot-password')) {
            $request->validate([
                'cf-turnstile-response' => ['bail', 'required', 'string', 'max:2048', new TurnstileRule],
            ], [
                'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan terlebih dahulu.',
                'cf-turnstile-response.string' => 'Ulangi verifikasi keamanan.',
                'cf-turnstile-response.max' => 'Ulangi verifikasi keamanan.',
            ]);
        }

        return $next($request);
    }
}
