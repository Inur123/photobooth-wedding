<?php

namespace App\Http\Controllers;

use App\Enums\ContributionType;
use App\Enums\GalleryVisibility;
use App\Events\ContributionCreated;
use App\Http\Requests\StoreContributionRequest;
use App\Jobs\ProcessContributionMedia;
use App\Models\Event;
use App\Support\EventAccess;
use App\Support\GalleryPreviews;
use App\Support\MediaRemoval;
use App\Support\RecordingInspector;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use League\Flysystem\FilesystemException;

class EventExperienceController extends Controller
{
    public function showOwner(Request $request, Event $event, string $token, string $section = 'album'): RedirectResponse
    {
        abort_unless(EventAccess::linkValid($event) && hash_equals((string) $event->owner_access_token, $token), 404);
        $request->session()->regenerate();
        $request->session()->put('event_owner.'.$event->id, hash('sha256', $token));

        return redirect()->route('event.owner.album', ['event' => $event, 'section' => $section])
            ->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function ownerAlbum(Request $request, Event $event, string $section = 'album'): Response
    {
        abort_unless($event->galleryAvailable() && EventAccess::canViewPrivate($request, $event), 404);

        return Inertia::render('event/Show', $this->experiencePayload($request, $event, $section, isOwner: true));
    }

    public function rotateOwner(Request $request, Event $event): RedirectResponse
    {
        abort_unless($this->authenticatedUser($request)->is_admin || $event->user_id === $this->authenticatedUser($request)->id, 403);
        $event->rotateOwnerLink();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tautan pribadi lama sudah dicabut.']);

        return back();
    }

    public function show(Request $request, Event $event, string $section = 'cover'): Response
    {
        return Inertia::render('event/Show', $this->experiencePayload(
            $request,
            $event,
            $section,
            isOwner: false,
        ));
    }

    public function store(StoreContributionRequest $request, Event $event): RedirectResponse
    {
        $data = $request->validated();
        $type = ContributionType::from($request->string('type')->toString());

        // Idempotency: jika client_upload_id sudah ada, kembalikan sukses tanpa buat ulang
        $clientUploadId = $data['client_upload_id'] ?? null;
        if ($clientUploadId) {
            $existing = $event->contributions()->where('client_upload_id', $clientUploadId)->first();
            if ($existing) {
                Inertia::flash('toast', ['type' => 'success', 'message' => 'Momenmu sudah berhasil dititipkan.']);

                return $this->afterSubmission($request, $event, $type);
            }
        }

        $contribution = [
            'type' => $type,
            'guest_name' => $data['guest_name'],
            'visibility' => $event->gallery_visibility === GalleryVisibility::Private ? 'private' : $data['visibility'],
            'file_disk' => 'r2',
            'frame_id' => $data['frame_id'] ?? null,
            'layout' => $data['layout'] ?? null,
            'message' => $data['message'] ?? null,
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'client_upload_id' => $clientUploadId ?: null,
            'is_approved' => true,
            // Status awal: foto akan diproses oleh queue, lainnya langsung done
            'processing_status' => $type === ContributionType::Photo ? 'pending' : 'done',
        ];

        if (($data['file'] ?? null) instanceof UploadedFile) {
            $file = $data['file'];
            if ($type === ContributionType::Video || $type === ContributionType::Voice) {
                $limit = $type === ContributionType::Voice ? 60 : ($event->package?->resolvedVideoMaxSeconds() ?? 0);
                $contribution['duration_seconds'] = app(RecordingInspector::class)->duration($file, $type, $limit);
            }
            $detectedMime = $file->getMimeType() ?? 'application/octet-stream';
            $mimeType = ($type === ContributionType::Voice && str_starts_with($detectedMime, 'video/'))
                ? 'audio/'.substr($detectedMime, 6)
                : $detectedMime;
            try {
                $path = $file->store("photobooth/events/{$event->id}/{$type->value}", 'r2');
            } catch (FilesystemException $failure) {
                report($failure);
                $path = false;
            }
            if (! $path) {
                throw ValidationException::withMessages(['file' => 'Penyimpanan gagal. Silakan coba lagi.']);
            }
            $contribution += [
                'file_path' => $path,
                'mime_type' => $mimeType,
                'size_bytes' => $file->getSize(),
            ];
        }

        try {
            $newContribution = $event->contributions()->create($contribution);
        } catch (\Throwable $exception) {
            MediaRemoval::schedule('r2', $contribution['file_path'] ?? null);
            if ($exception instanceof UniqueConstraintViolationException && $clientUploadId) {
                if ($event->contributions()->where('client_upload_id', $clientUploadId)->exists()) {
                    return $this->afterSubmission($request, $event, $type);
                }
                throw ValidationException::withMessages(['client_upload_id' => 'Buka ulang formulir kiriman ini.']);
            }
            throw $exception;
        }

        if ($type === ContributionType::Photo && $newContribution->file_path) {
            ProcessContributionMedia::dispatch($newContribution);
        }

        if ($newContribution->is_approved && $type !== ContributionType::Photo) {
            event(new ContributionCreated($newContribution->load('event')));
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $contribution['visibility'] === 'private'
                ? 'Momen privat berhasil dititipkan untuk pemilik acara.'
                : 'Terima kasih! Momenmu berhasil dititipkan.',
        ]);

        return $this->afterSubmission($request, $event, $type);
    }

    private function afterSubmission(StoreContributionRequest $request, Event $event, ContributionType $type): RedirectResponse
    {
        $section = match ($type) {
            ContributionType::Photo => 'album',
            ContributionType::Video => 'reels',
            ContributionType::Voice, ContributionType::Wish => 'catatan',
        };
        $owner = $request->boolean('owner_view') && EventAccess::canViewPrivate($request, $event);
        $params = ['event' => $event, 'section' => $section];
        if ($section === 'album' && $request->validated('view') === 'grid') {
            $params['view'] = 'grid';
        }

        return to_route($owner ? 'event.owner.album' : 'event.section', $params);
    }

    public function gallery(Request $request, Event $event): Response
    {
        abort_if(
            $event->gallery_visibility === GalleryVisibility::Private && ! EventAccess::canViewPrivate($request, $event),
            403,
        );

        $isOwner = EventAccess::canViewPrivate($request, $event);

        return Inertia::render('event/Gallery', $this->experiencePayload(
            $request,
            $event,
            'album',
            isOwner: $isOwner,
        ));
    }

    /** @return array<string, mixed> */
    private function experiencePayload(
        Request $request,
        Event $event,
        string $section,
        bool $isOwner = false,
    ): array {
        $event->syncStatus();
        $event->load(['theme', 'package']);
        $canViewPrivate = $event->galleryAvailable() && ($isOwner || ($request->user()?->is_admin && EventAccess::canViewPrivate($request, $event)));
        $canViewGallery = $event->galleryAvailable() && ($event->gallery_visibility !== GalleryVisibility::Private || $canViewPrivate);
        $navigation = $this->navigationPayload($request, $section, (bool) $event->package?->allow_video);
        $types = match ($navigation['tab']) {
            'reels' => ['video'],
            'notes' => $navigation['filter'] === 'all' ? ['wish', 'voice'] : [$navigation['filter']],
            'info' => [],
            default => ['photo'],
        };
        $window = max(15, (int) $request->header('X-Gallery-Window', '15'));
        $limit = $request->has('cursor') ? 15 : min(150, $window);
        $query = $event->contributions()->where('is_approved', true)
            ->where('processing_status', 'done')->whereIn('type', $types)
            ->when(! $canViewPrivate, fn ($q) => $q->where('visibility', 'public'));

        return [
            'navigation' => $navigation,
            // Compare only visible IDs before replacing a long, unchanged feed.
            'galleryIds' => Inertia::optional(fn () => $canViewGallery
                ? (clone $query)->latest('created_at')->latest('id')->limit(min($window, 10000))->pluck('id')
                : []),
            'totalContributions' => fn () => $canViewGallery ? (clone $query)->count() : 0,
            'event' => $this->eventPayload($event),
            'isOpen' => $event->isOpen(),
            'canViewGallery' => (bool) $canViewGallery,
            'canViewPrivate' => $canViewPrivate,
            'ownerView' => $isOwner,
            'frames' => [],
            'contributions' => function () use ($canViewGallery, $query, $limit, $navigation, $event, $request) {
                if (! $canViewGallery) {
                    return [];
                }

                $page = (clone $query)->latest('created_at')->latest('id')
                    ->cursorPaginate($limit, ['id', 'type', 'layout', 'guest_name', 'message', 'visibility', 'file_disk', 'file_path', 'thumbnail_path', 'mime_type', 'duration_seconds', 'created_at', 'width', 'height', 'dominant_color', 'processing_status']);

                if ($navigation['section'] === 'album' && $navigation['view'] === 'grid'
                    && $event->gallery_visibility === GalleryVisibility::Public && ! $request->has('cursor')) {
                    $known = explode(',', (string) $request->header('X-Gallery-Known'), 16);
                    GalleryPreviews::attach($event, $page->getCollection()->take(15), $known);
                }

                return Inertia::scroll($page)->configureMergeIntent()->matchOn('data.id');
            },
        ];
    }

    /** @return array<string, string> */
    private function navigationPayload(Request $request, string $section, bool $allowVideo = true): array
    {
        $tabs = ['album' => 'album', 'reels' => 'reels', 'catatan' => 'notes', 'acara' => 'info'];
        $from = $request->query('from');
        $tab = $section === 'titip' ? ($tabs[is_string($from) ? $from : ''] ?? 'album') : ($tabs[$section] ?? 'album');
        if (! $allowVideo && $tab === 'reels') {
            $tab = 'album';
        }
        $filter = $request->query('filter');

        return [
            'section' => $section,
            'tab' => $tab,
            'view' => $request->query('view') === 'grid' ? 'grid' : 'feed',
            'filter' => in_array($filter, ['wish', 'voice'], true) ? $filter : 'all',
        ];
    }

    /** @return array<string, mixed> */
    private function eventPayload(Event $event): array
    {
        $package = $event->package;

        return [
            'slug' => $event->slug,
            'category' => $event->category,
            'party_one_name' => $event->party_one_name,
            'party_two_name' => $event->party_two_name,
            'event_date' => $event->event_date?->toDateString(),
            'venue' => $event->venue,
            'welcome_message' => $event->welcome_message,
            'colors' => $event->colors(),
            'cover_url' => $event->cover_path ? asset('storage/'.$event->cover_path) : null,
            'gallery_visibility' => $event->gallery_visibility,
            'gallery_available' => $event->galleryAvailable(),
            'indexable' => $event->galleryAvailable() && $event->status->value !== 'draft' && $event->gallery_visibility === GalleryVisibility::Public,
            'theme' => $event->supportsCustomTheme() ? ($event->theme->slug ?? 'titip-momen') : 'titip-momen',
            'package_name' => $package?->name,
            'capabilities' => [
                'types' => $package ? $package->allowedContributionTypes() : ['photo', 'voice', 'wish'],
                'photo_layouts' => $package ? $package->allowedPhotoLayouts() : [1],
                'max_duration_seconds' => 60,
                'max_video_seconds' => $package ? $package->resolvedVideoMaxSeconds() : 0,
                'max_video_kb' => $package ? $package->resolvedVideoMaxKb() : 0,
                'max_photo_kb' => 4096,
                'max_voice_kb' => 5120,
                'max_voice_seconds' => 60,
                'max_frames' => $package->max_frames ?? 1,
            ],
        ];
    }
}
