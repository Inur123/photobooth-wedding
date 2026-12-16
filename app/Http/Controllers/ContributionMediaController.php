<?php

namespace App\Http\Controllers;

use App\Enums\GalleryVisibility;
use App\Models\Contribution;
use App\Support\EventAccess;
use Aws\Exception\AwsException;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ContributionMediaController extends Controller
{
    public function __invoke(Request $request, Contribution $contribution, string $asset = 'file'): Response
    {
        $event = $contribution->event;
        abort_unless($event !== null && $event->galleryAvailable(), 404);
        $public = $contribution->visibility === 'public'
            && $contribution->is_approved
            && $event->gallery_visibility !== GalleryVisibility::Private;
        abort_unless($public || ($contribution->is_approved && EventAccess::canViewPrivate($request, $event))
            || $request->user()?->is_admin, 404);
        $path = $asset === 'thumbnail' ? $contribution->thumbnail_path : $contribution->file_path;
        abort_unless((bool) $path, 404);

        $disk = Storage::disk($contribution->file_disk);
        abort_unless($contribution->processing_status === 'done', 404);

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $asset === 'thumbnail' ? 'image/webp' : ($contribution->mime_type ?: 'application/octet-stream'),
        ];

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        if ($disk instanceof AwsS3V3Adapter) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $filename = 'momen'.(preg_match('/^[a-z0-9]{1,8}$/', $extension) ? '.'.$extension : '');
            $headers['Content-Disposition'] = HeaderUtils::makeDisposition($disposition, $filename);

            return $this->streamMedia($request, $disk, $path, $headers);
        }

        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), $headers)->setContentDisposition($disposition);
    }

    /** @param array<string, string> $headers */
    private function streamMedia(Request $request, AwsS3V3Adapter $disk, string $path, array $headers): Response
    {
        $params = [
            'Bucket' => $disk->getConfig()['bucket'],
            'Key' => $disk->path($path),
        ];
        $range = $request->header('Range');
        if (! $request->isMethod('HEAD') && is_string($range) && preg_match('/^bytes=(?:\d+-\d*|-\d+)$/D', $range)) {
            $params['Range'] = $range;
        }

        try {
            $client = $disk->getClient();
            $object = $request->isMethod('HEAD')
                ? $client->headObject($params)
                : $client->getObject($params + ['@http' => ['stream' => true]]);
        } catch (AwsException $e) {
            if ($e->getStatusCode() === 416) {
                return response('', 416, ['Cache-Control' => 'private, no-store']);
            }
            abort_if($e->getStatusCode() === 404, 404);
            report($e);
            abort(503);
        }

        $headers['Accept-Ranges'] = 'bytes';
        if (is_numeric($object['ContentLength'])) {
            $headers['Content-Length'] = (string) $object['ContentLength'];
        }
        if ($request->isMethod('HEAD')) {
            return response('', 200, $headers);
        }
        if (is_string($object['ContentRange'])) {
            $headers['Content-Range'] = $object['ContentRange'];
        }
        $body = $object['Body'];
        abort_unless($body instanceof StreamInterface, 503);

        return response()->stream(static function () use ($body): void {
            try {
                while (! $body->eof() && ! connection_aborted()) {
                    echo $body->read(65536);
                }
            } catch (Throwable $e) {
                report($e);
            } finally {
                $body->close();
            }
        }, isset($headers['Content-Range']) ? 206 : 200, $headers);
    }
}
