<?php

namespace App\Support;

use App\Enums\ContributionType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use Throwable;

class RecordingInspector
{
    public function duration(UploadedFile $file, ContributionType $type, int $limit): int
    {
        $process = new Process([
            Config::string('services.ffprobe.binary'), '-v', 'error',
            '-protocol_whitelist', 'file', '-format_whitelist', 'mov,mp4,m4a,3gp,3g2,mj2,matroska,webm,wav,mp3,ogg,aac',
            '-max_alloc', '67108864', '-show_entries', 'stream=codec_type,width,height:format=duration:packet=pts_time,duration_time',
            '-of', 'json', $file->getPathname(),
        ]);
        $process->setTimeout(10);
        $received = 0;
        try {
            $process->mustRun(static function (string $type, string $chunk) use (&$received): void {
                $received += strlen($chunk);
                if ($received > 4194304) {
                    throw new \RuntimeException('Metadata rekaman terlalu besar.');
                }
            });
            $info = json_decode($process->getOutput(), true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['file' => 'Rekaman tidak dapat dibaca. Coba rekam ulang atau pilih berkas lain.']);
        }

        if (! is_array($info) || ! is_array($info['streams'] ?? null) || ! is_array($info['packets'] ?? null)) {
            throw ValidationException::withMessages(['file' => 'Rekaman tidak memiliki data media yang lengkap.']);
        }
        $streams = $info['streams'];
        $kinds = array_column($streams, 'codec_type');
        $video = in_array('video', $kinds, true);
        $audio = in_array('audio', $kinds, true);
        if (($type === ContributionType::Video && ! $video) || ($type === ContributionType::Voice && (! $audio || $video))) {
            throw ValidationException::withMessages(['file' => 'Isi berkas tidak sesuai dengan jenis rekaman.']);
        }

        foreach ($streams as $stream) {
            if (! is_array($stream) || ! is_int($stream['width'] ?? 0) || ! is_int($stream['height'] ?? 0)
                || ($stream['width'] ?? 0) * ($stream['height'] ?? 0) > 16777216) {
                throw ValidationException::withMessages(['file' => 'Resolusi video terlalu besar.']);
            }
        }

        // MediaRecorder WebM files can omit the container duration.
        $duration = is_array($info['format'] ?? null) ? ($info['format']['duration'] ?? null) : null;
        $seconds = is_numeric($duration) ? (float) $duration : 0.0;
        $start = INF;
        $end = -INF;
        foreach ($info['packets'] as $packet) {
            if (is_array($packet) && is_numeric($packet['pts_time'] ?? null)) {
                $time = (float) $packet['pts_time'];
                $start = min($start, $time);
                $end = max($end, $time + (is_numeric($packet['duration_time'] ?? null) ? (float) $packet['duration_time'] : 0.0));
            }
        }
        $seconds = max($seconds, $end - $start);
        if (! is_finite($seconds) || $seconds <= 0 || $seconds > $limit + 0.25 || empty($info['packets'])) {
            throw ValidationException::withMessages(['duration_seconds' => "Durasi rekaman tidak valid atau melebihi {$limit} detik."]);
        }

        return min($limit, max(1, (int) round($seconds)));
    }
}
