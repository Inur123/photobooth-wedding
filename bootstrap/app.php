<?php

use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ValidateTurnstile;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            SecurityHeaders::class,
            HandleAppearance::class,
            EnsureUserIsActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            ValidateTurnstile::class,
        ]);

        $middleware->alias([
            'admin' => EnsureIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $msg = 'Berkas terlalu besar. Pilih berkas yang lebih kecil lalu coba lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 413);
            }

            return back()->withErrors(['file' => $msg])->with('error', $msg);
        });

        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $statusCode = $response->getStatusCode();
            if ($request->expectsJson() || $request->is('api/*')) {
                if ($response instanceof JsonResponse && $statusCode >= 400
                    && ! $e instanceof ValidationException && ! $e instanceof PostTooLargeException) {
                    $response->setData(['message' => match ($statusCode) {
                        401 => 'Silakan masuk untuk melanjutkan.',
                        403 => 'Anda tidak memiliki akses.',
                        404 => 'Halaman atau berkas tidak ditemukan.',
                        419 => 'Sesi berakhir. Muat ulang halaman.',
                        429 => 'Tunggu sebentar sebelum mencoba lagi.',
                        default => 'Permintaan belum berhasil. Silakan coba lagi.',
                    }]);
                }

                return $response;
            }

            if ($statusCode >= 400 && $statusCode < 600) {
                if ($statusCode === 429 && $request->header('X-Inertia') && $request->routeIs('event.contributions.store')) {
                    $seconds = max(1, (int) $response->headers->get('Retry-After', '60'));

                    return back()->withErrors([
                        'message' => 'Terlalu banyak kiriman. Tunggu sebentar, lalu coba lagi.',
                        'retry_after' => (string) $seconds,
                    ])->withHeaders(['Retry-After' => (string) $seconds]);
                }

                if ($statusCode === 419 && $request->header('X-Inertia') && ! $request->isMethod('GET')) {
                    return back()->withErrors([
                        'message' => 'Sesi Anda telah kedaluwarsa, silakan coba lagi.',
                    ])->with('error', 'Sesi Anda telah kedaluwarsa, silakan coba lagi.');
                }

                $page = Inertia::render('Error', [
                    'status' => $statusCode,
                ])
                    ->toResponse($request)
                    ->setStatusCode($statusCode);
                foreach (['Retry-After', 'Allow', 'WWW-Authenticate'] as $header) {
                    if ($response->headers->has($header)) {
                        $page->headers->set($header, $response->headers->get($header));
                    }
                }

                return $page;
            }

            return $response;
        });
    })->create();
