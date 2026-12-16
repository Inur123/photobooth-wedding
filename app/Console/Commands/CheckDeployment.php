<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Process;
use Throwable;

#[Signature('app:check-deployment')]
#[Description('Periksa konfigurasi produksi tanpa menampilkan rahasia atau mengakses layanan eksternal.')]
class CheckDeployment extends Command
{
    public function handle(): int
    {
        $queue = Config::string('queue.default');
        $endpoint = config('filesystems.disks.r2.endpoint');
        $checks = [
            'APP_ENV=production dan APP_DEBUG=false' => app()->isProduction() && ! config('app.debug'),
            'APP_KEY harus tersedia' => filled(config('app.key')),
            'HTTPS dan SESSION_SECURE_COOKIE=true' => str_starts_with(Config::string('app.url'), 'https://') && config('session.secure'),
            'Antrean asinkron dan retry_after lebih dari 600 detik' => ! in_array($queue, ['sync', 'null', 'deferred', 'background'], true)
                && Config::integer("queue.connections.{$queue}.retry_after", 660) > 600,
            'Cache bersama untuk status ekspor' => ! in_array(config('cache.default'), ['array', 'null'], true),
            'Endpoint R2 harus memakai HTTPS' => is_string($endpoint) && str_starts_with($endpoint, 'https://'),
            'Ekstensi GD, WebP dan ZIP' => function_exists('imagewebp') && class_exists(\ZipArchive::class),
        ];
        foreach (['key', 'secret', 'bucket'] as $name) {
            $checks["R2 {$name} harus tersedia"] = filled(config("filesystems.disks.r2.{$name}"));
        }
        foreach (['site_key', 'secret_key'] as $name) {
            $key = Config::string("services.turnstile.{$name}");
            $checks["Turnstile {$name} harus memakai kunci produksi"] = $key !== '' && ! preg_match('/^[1-3]x0{12,}/', $key);
        }
        if (config('broadcasting.default') === 'reverb') {
            $origins = Config::array('reverb.apps.apps.0.allowed_origins', []);
            $checks['Reverb memerlukan origin aplikasi yang spesifik'] = in_array(parse_url(Config::string('app.url'), PHP_URL_HOST), $origins, true)
                && ! in_array('*', $origins, true);
            $checks['Reverb memerlukan TLS dan pembatasan laju pesan'] = config('broadcasting.connections.reverb.options.useTLS')
                && config('reverb.apps.apps.0.rate_limiting.enabled');
            foreach (['key', 'secret', 'app_id', 'options.host'] as $name) {
                $checks["Reverb {$name} harus tersedia"] = filled(config("broadcasting.connections.reverb.{$name}"));
            }
        }
        try {
            $checks['ffprobe harus bisa dijalankan'] = Process::timeout(5)
                ->run([Config::string('services.ffprobe.binary'), '-version'])->successful();
        } catch (Throwable) {
            $checks['ffprobe harus bisa dijalankan'] = false;
        }

        foreach ($checks as $label => $passed) {
            if (! $passed) {
                $this->error($label);
            }
        }
        if (count(array_filter($checks)) !== count($checks)) {
            return self::FAILURE;
        }
        $this->info('Konfigurasi dasar lulus. Uji izin bucket, worker dan koneksi di staging.');

        return self::SUCCESS;
    }
}
