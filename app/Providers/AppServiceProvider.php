<?php

namespace App\Providers;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->cleanStaleViteHotFile();
        $this->configureDefaults();

        RateLimiter::for('contributions', static function (Request $request): array {
            $event = $request->route('event');
            $slug = strtolower($event instanceof Event ? $event->slug : (string) $event);
            $guest = $request->user()->id ?? $request->session()->getId();

            return [
                Limit::perMinute(10)->by("guest:{$slug}:{$guest}"),
                Limit::perMinute(600)->by("network:{$slug}:{$request->ip()}"),
            ];
        });

        if (! app()->isProduction()) {
            Model::preventLazyLoading();
        }
    }

    /**
     * Bersihkan file public/hot jika server Vite dev sudah tidak aktif
     * agar aset build tetap dimuat dan tidak menyebabkan layar blank / CSS hilang.
     */
    protected function cleanStaleViteHotFile(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $hotPath = public_path('hot');
        if (! is_file($hotPath)) {
            return;
        }

        $url = trim((string) @file_get_contents($hotPath));
        if ($url === '') {
            @unlink($hotPath);

            return;
        }

        $parts = parse_url($url);
        $host = $parts['host'] ?? '127.0.0.1';
        $port = (int) ($parts['port'] ?? 5173);

        $fp = @fsockopen($host, $port, $errno, $errstr, 0.05);
        if ($fp) {
            fclose($fp);
        } else {
            @unlink($hotPath);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => Password::min(8));
    }
}
