<?php

namespace App\Http\Controllers;

use App\Actions\SaveEvent;
use App\Events\ContributionDeleted;
use App\Events\ContributionUpdated;
use App\Http\Requests\SaveEventRequest;
use App\Jobs\PrepareEventArchive;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Package;
use App\Models\Theme;
use App\Support\EventArchive;
use App\Support\MediaRemoval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClientEventController extends Controller
{
    private function unassignedPackage(): Package
    {
        return new Package([
            'name' => 'Paket belum ditetapkan', 'slug' => '', 'price' => 0, 'gallery_days' => 0,
            'max_frames' => 1, 'allow_zip_download' => false, 'allow_custom_theme' => false,
            'allow_video' => false, 'max_video_seconds' => 0, 'benefits' => [],
        ]);
    }

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $package = $request->string('paket')->toString();
        $owned = Event::where('user_id', $this->authenticatedUser($request)->id)
            ->matching($search);
        $selected = $package !== '' ? (clone $owned)->active()
            ->whereHas('package', fn ($query) => $query->where('slug', $package))
            ->latest()->latest('id')->value('id') : null;

        $events = $this->paginateWithinRange(
            $owned->with(['package', 'theme'])->withCount('contributions')
                ->when($selected, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$selected]))
                ->latest()->latest('id'),
            6,
        );

        return Inertia::render('client/events/Index', [
            'pagination' => $this->pageInfo($events),
            'search' => $search,
            'packageSlug' => $package,
            'selectedEventId' => $selected,
            'userEvents' => $events->getCollection()->map(fn (Event $event) => [
                'id' => $event->id,
                'slug' => $event->slug,
                'party_one_name' => $event->party_one_name,
                'party_two_name' => $event->party_two_name,
                'display_name' => $event->party_one_name.($event->party_two_name ? ' & '.$event->party_two_name : ''),
                'event_date' => $event->event_date?->toDateString(),
                'expires_at' => $event->expires_at?->toIso8601String(),
                'gallery_available' => $event->galleryAvailable(),
                'venue' => $event->venue,
                'status' => $event->displayStatus()->value,
                'contributions_count' => $event->contributions_count,
                'package' => $event->package ?? $this->unassignedPackage(),
                'colors' => $event->colors(),
                'guest_url' => route('event.show', $event),
            ]),
        ]);
    }

    public function show(Request $request, Event $event): Response
    {
        abort_unless($event->user_id === $this->authenticatedUser($request)->id, 403);

        $event->load(['package', 'theme']);
        $filter = $request->query('filter');
        if (! in_array($filter, ['approved', 'hidden'], true)) {
            $filter = 'all';
        }

        return Inertia::render('client/events/Show', [
            'event' => array_merge($event->toArray(), [
                'event_date' => $event->event_date?->toDateString(),
                'cover_url' => $event->cover_path ? asset('storage/'.$event->cover_path) : null,
                'status' => $event->displayStatus()->value,
                'gallery_available' => $event->galleryAvailable(),
            ]),
            'package' => $event->package ?? $this->unassignedPackage(),
            'themes' => Theme::where('is_active', true)
                ->orWhere('id', $event->theme_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'mood', 'primary_color', 'accent_color', 'neutral_color']),
            'guestUrl' => route('event.show', $event),
            'galleryUrl' => route('event.gallery', $event),
            'ownerUrl' => $event->galleryAvailable() ? $event->ownerUrl() : null,
            'filter' => $filter,
            'archive' => fn () => EventArchive::status($event, $this->authenticatedUser($request)->id),
            'eventColors' => $event->colors(),
            'allowedLayouts' => $event->package?->allowedPhotoLayouts() ?? [1],
            'stats' => function () use ($event) {
                $counts = $event->contributions()
                    ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) as approved, SUM(CASE WHEN is_approved = 0 THEN 1 ELSE 0 END) as hidden')
                    ->first();

                return [
                    'total' => (int) ($counts->total ?? 0),
                    'approved' => (int) ($counts->approved ?? 0),
                    'hidden' => (int) ($counts->hidden ?? 0),
                ];
            },
            'contributions' => fn () => $this->paginateContributions(
                $event->contributions()->getQuery()
                    ->when($filter !== 'all', fn ($query) => $query->where('is_approved', $filter === 'approved')),
                12,
            ),
        ]);
    }

    public function update(SaveEventRequest $request, Event $event, SaveEvent $save): RedirectResponse
    {
        $save->handle($event, $request->eventData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Detail acaramu berhasil diperbarui.']);

        return back();
    }

    public function toggleContribution(Request $request, Event $event, Contribution $contribution): RedirectResponse
    {
        abort_unless($event->user_id === $this->authenticatedUser($request)->id && $contribution->event_id === $event->id, 403);

        $contribution->update([
            'is_approved' => ! $contribution->is_approved,
        ]);

        event(new ContributionUpdated($contribution->load('event')));

        $message = match (true) {
            ! $contribution->is_approved => 'Kiriman disembunyikan dari galeri.',
            $contribution->visibility === 'private' => 'Kiriman disetujui untuk galeri pribadi pemilik acara.',
            default => 'Kiriman ditampilkan di galeri.',
        };
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    public function destroyContribution(Request $request, Event $event, Contribution $contribution): RedirectResponse
    {
        abort_unless($event->user_id === $this->authenticatedUser($request)->id && $contribution->event_id === $event->id, 403);

        $contributionId = $contribution->id;
        $eventSlug = $event->slug;
        $eventId = $event->id;

        MediaRemoval::deleteContribution($contribution);

        event(new ContributionDeleted($contributionId, $eventSlug, $eventId));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Momen berhasil dihapus permanen.']);

        return back();
    }

    public function prepareZip(Request $request, Event $event): RedirectResponse
    {
        $userId = $this->authenticatedUser($request)->id;
        abort_unless($event->user_id === $userId && $event->galleryAvailable() && $event->package?->allow_zip_download, 403);
        $key = EventArchive::key($event, $userId);
        $id = (string) Str::uuid();
        if (Cache::add($key.'.pending', $id, now()->addMinutes(15))) {
            Cache::put($key, ['state' => 'pending'], now()->addMinutes(15));
            try {
                PrepareEventArchive::dispatch($event->id, $userId, $id);
            } catch (\Throwable $failure) {
                report($failure);
                Cache::forget($key.'.pending');
                Cache::put($key, ['state' => 'failed'], now()->addMinutes(15));
            }
        }

        return back();
    }

    public function downloadZip(Request $request, Event $event): BinaryFileResponse
    {
        abort_unless($event->user_id === $this->authenticatedUser($request)->id || $this->authenticatedUser($request)->is_admin, 403);
        abort_unless($event->package?->allow_zip_download && $event->galleryAvailable(), 403);
        if ($request->has('archive')) {
            $archive = Cache::get(EventArchive::key($event, $this->authenticatedUser($request)->id));
            abort_unless(is_array($archive) && ($archive['state'] ?? null) === 'ready'
                && is_string($archive['id'] ?? null) && Str::isUuid($archive['id'])
                && $request->query('archive') === $archive['id'], 404);
            abort_unless(($archive['revision'] ?? null) === EventArchive::revision($event), 409, 'Isi album berubah. Siapkan ulang arsip.');
            $path = EventArchive::path($archive['id']);
            abort_unless(is_file($path), 404);

            return response()->download($path, "momen_{$event->slug}.zip", ['Cache-Control' => 'private, no-store']);
        }

        $items = $event->contributions()->where('is_approved', true);
        abort_unless($items->exists(), 404);
        abort_if($items->count() > 100 || $items->sum('size_bytes') > 134217728, 409, 'Siapkan ZIP melalui dasbor acara.');
        try {
            $path = EventArchive::build($event, (string) Str::uuid());
        } catch (\Throwable $failure) {
            report($failure);
            abort(409, 'Arsip belum lengkap. Pastikan semua kiriman tersedia lalu coba lagi.');
        }

        return response()->download($path, "momen_{$event->slug}.zip", ['Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
    }
}
