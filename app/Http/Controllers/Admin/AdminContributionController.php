<?php

namespace App\Http\Controllers\Admin;

use App\Events\ContributionDeleted;
use App\Events\ContributionUpdated;
use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Event;
use App\Support\MediaRemoval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use function in_array;

class AdminContributionController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->string('filter', 'all')->toString();
        if (! in_array($filter, ['all', 'approved', 'hidden'], true)) {
            $filter = 'all';
        }

        $selectedEventId = $request->string('event')->toString() ?: null;

        $search = $request->string('search')->trim()->toString();
        $eventQuery = Event::query()
            ->select(['id', 'slug', 'party_one_name', 'party_two_name', 'event_date', 'venue', 'status', 'expires_at', 'cover_path'])
            ->when($selectedEventId, fn ($query) => $query->whereKey($selectedEventId),
                fn ($query) => $query->matching($search))
            ->withCount([
                'contributions as total_contributions_count',
                'contributions as approved_contributions_count' => fn ($q) => $q->where('is_approved', true),
            ])
            ->latest()->latest('id');
        $eventPage = $selectedEventId ? null : $this->paginateWithinRange($eventQuery, 12);
        $events = ($eventPage?->getCollection() ?? $eventQuery->get())
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'slug' => $event->slug,
                'party_one_name' => $event->party_one_name,
                'party_two_name' => $event->party_two_name,
                'event_date' => $event->event_date?->toDateString(),
                'venue' => $event->venue,
                'status' => $event->displayStatus()->value,
                'cover_url' => $event->cover_path ? asset('storage/'.$event->cover_path) : null,
                'total_count' => (int) ($event->total_contributions_count ?? 0),
                'approved_count' => (int) ($event->approved_contributions_count ?? 0),
                'hidden_count' => (int) $event->total_contributions_count - (int) $event->approved_contributions_count,
            ]);

        $props = [
            'events' => $events,
            'pagination' => $eventPage ? $this->pageInfo($eventPage) : null,
            'search' => $search,
            'eventPage' => $eventPage?->currentPage() ?? max(1, $request->integer('eventPage', 1)),
            'selectedEventId' => $selectedEventId,
            'filter' => $filter,
        ];

        if (! $selectedEventId && ! $request->has('filter')) {
            return Inertia::render('admin/contributions/Index', $props);
        }

        $query = Contribution::query()
            ->when($selectedEventId, fn ($q) => $q->where('event_id', $selectedEventId));

        if ($filter === 'approved') {
            $query->where('is_approved', true);
        } elseif ($filter === 'hidden') {
            $query->where('is_approved', false);
        }

        $contributions = $this->paginateContributions($query, 20);

        $summary = $events->first();

        return Inertia::render('admin/contributions/Index', [
            ...$props,
            'contributions' => $contributions,
            'counts' => $selectedEventId ? [
                'all' => $summary['total_count'] ?? 0,
                'approved' => $summary['approved_count'] ?? 0,
                'hidden' => $summary['hidden_count'] ?? 0,
            ] : [
                'all' => Contribution::count(),
                'approved' => Contribution::where('is_approved', true)->count(),
                'hidden' => Contribution::where('is_approved', false)->count(),
            ],
        ]);
    }

    public function approve(Contribution $contribution): RedirectResponse
    {
        $contribution->update(['is_approved' => true]);

        event(new ContributionUpdated($contribution->load('event')));

        Inertia::flash('toast', ['type' => 'success', 'message' => $contribution->visibility === 'private' ? 'Kiriman disetujui untuk galeri pribadi pemilik acara.' : 'Kiriman ditampilkan di galeri.']);

        return back();
    }

    public function reject(Contribution $contribution): RedirectResponse
    {
        $contribution->update(['is_approved' => false]);

        event(new ContributionUpdated($contribution->load('event')));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kiriman disembunyikan dari galeri.']);

        return back();
    }

    public function destroy(Contribution $contribution): RedirectResponse
    {
        $id = $contribution->id;
        $event = $contribution->event;

        MediaRemoval::deleteContribution($contribution);

        if ($event) {
            event(new ContributionDeleted($id, $event->slug, $event->id));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kiriman berhasil dihapus.']);

        return back();
    }
}
