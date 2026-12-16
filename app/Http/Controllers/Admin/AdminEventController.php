<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveEvent;
use App\Events\EventStatusUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\Package;
use App\Models\Theme;
use App\Models\User;
use App\Support\MediaRemoval;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AdminEventController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $query = Event::with(['package:id,name,allow_custom_theme,gallery_days', 'theme:id,name', 'user:id,name,email'])
            ->withCount('contributions')
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('party_one_name', 'like', "%{$search}%")
                    ->orWhere('party_two_name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('venue', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $events = $this->paginateWithinRange($query->orderByDesc('id'), 15);
        $events->through(function (Event $event) {
            $event->syncStatus();

            return [...$event->toArray(), 'status' => $event->displayStatus()->value];
        });

        return Inertia::render('admin/events/Index', [
            'events' => $events,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function clients(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();

        return response()->json($this->clientOptions($search))->header('Cache-Control', 'private, no-store');
    }

    /** @return Collection<int, User> */
    private function clientOptions(string $search = '', ?string $selected = null): Collection
    {
        return User::where('is_admin', false)
            ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
            ->when($selected, fn ($query) => $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$selected]))
            ->orderBy('name')->orderBy('id')->limit(25)
            ->get(['id', 'name', 'email']);
    }

    public function create(): Response
    {
        return Inertia::render('admin/events/Create', [
            'packages' => Package::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'price', 'gallery_days', 'max_frames', 'allow_zip_download', 'allow_custom_theme', 'allow_video', 'max_video_seconds']),
            'themes' => Theme::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'mood', 'primary_color', 'accent_color', 'neutral_color']),
            'clients' => $this->clientOptions(),
        ]);
    }

    public function store(SaveEventRequest $request, SaveEvent $save): RedirectResponse
    {
        $data = $request->eventData();
        $data['slug'] = $this->uniqueSlug(
            $request->string('party_one_name')->toString(),
            $request->string('party_two_name')->toString(),
            $request->string('event_date')->toString(),
        );
        $event = new Event;
        $save->handle($event, $data);

        event(new EventStatusUpdated($event->load(['package', 'theme'])));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Acara berhasil dibuat.']);

        return redirect()->route('events.edit', $event);
    }

    public function edit(Event $event): Response
    {
        $event->syncStatus();

        return Inertia::render('admin/events/Edit', [
            'event' => array_merge($event->load(['package:id,name,allow_custom_theme,gallery_days', 'theme:id,name', 'user:id,name,email'])->toArray(), [
                'notes' => $event->notes,
                'display_status' => $event->displayStatus()->value,
                'event_date' => $event->event_date?->toDateString(),
                'cover_url' => $event->cover_path ? asset('storage/'.$event->cover_path) : null,
                'is_manual_status' => (bool) $event->is_manual_status,
            ]),
            'ownerUrl' => $event->galleryAvailable() ? $event->ownerUrl() : null,
            'guestUrl' => route('event.show', $event),
            'eventColors' => $event->colors(),
            'packages' => Package::where('is_active', true)
                ->orWhere('id', $event->package_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'is_active', 'price', 'gallery_days', 'max_frames', 'allow_zip_download', 'allow_custom_theme', 'allow_video', 'max_video_seconds']),
            'themes' => Theme::where('is_active', true)
                ->orWhere('id', $event->theme_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'mood', 'primary_color', 'accent_color', 'neutral_color']),
            'clients' => $this->clientOptions(selected: $event->user_id),
        ]);
    }

    public function update(SaveEventRequest $request, Event $event, SaveEvent $save): RedirectResponse
    {
        $save->handle($event, $request->eventData());

        event(new EventStatusUpdated($event->load(['package', 'theme'])));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Acara berhasil diperbarui.']);

        return back();
    }

    public function toggleStatus(Request $request, Event $event): RedirectResponse
    {
        $action = $request->string('action')->toString();

        if ($action === 'auto') {
            $event->update(['is_manual_status' => false]);
            $event->syncStatus(broadcast: false);
            $label = $event->status->label();
            Inertia::flash('toast', ['type' => 'success', 'message' => "Status acara dikembalikan ke otomatis ({$label})."]);
        } else {
            $status = $request->string('status')->toString();
            if (in_array($status, ['active', 'closed', 'draft', 'expired'], true)) {
                $event->update([
                    'status' => $status,
                    'is_manual_status' => true,
                ]);
                $label = $event->status->label();
                Inertia::flash('toast', ['type' => 'success', 'message' => "Status acara diatur manual menjadi {$label}."]);
            }
        }

        event(new EventStatusUpdated($event->load(['package', 'theme'])));

        return back();
    }

    public function destroy(Event $event): RedirectResponse
    {
        MediaRemoval::deleteEvent($event);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Acara berhasil dihapus.']);

        return redirect()->route('events.index');
    }

    private function uniqueSlug(string $partyOne, ?string $partyTwo, ?string $eventDate): string
    {
        $year = $eventDate ? Carbon::parse($eventDate)->year : now()->year;
        $names = collect([$partyOne, $partyTwo])->filter()->implode('-');
        $base = Str::substr(Str::slug($names.'-'.$year), 0, 100);
        $slug = $base;
        $sequence = 2;

        while (Event::where('slug', $slug)->exists()) {
            $suffix = '-'.$sequence;
            $slug = Str::substr($base, 0, 100 - Str::length($suffix)).$suffix;
            $sequence++;
        }

        return $slug;
    }
}
