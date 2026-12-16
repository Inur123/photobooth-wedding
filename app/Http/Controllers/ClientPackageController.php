<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Package;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientPackageController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $this->authenticatedUser($request)->id;
        $availablePackages = Package::where('is_active', true)
            ->withCount(['events' => fn ($query) => $query->active()->where('user_id', $userId)])
            ->with(['events' => fn ($query) => $query->active()->where('user_id', $userId)
                ->select(['id', 'package_id', 'party_one_name', 'party_two_name'])
                ->latest()->latest('id')->limit(1)])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Package $pkg) => [
                'id' => $pkg->id,
                'name' => $pkg->name,
                'slug' => $pkg->slug,
                'tagline' => $pkg->tagline,
                'price' => $pkg->price,
                'gallery_days' => $pkg->gallery_days,
                'max_frames' => $pkg->max_frames,
                'allow_zip_download' => $pkg->allow_zip_download,
                'allow_custom_theme' => $pkg->allow_custom_theme,
                'allow_video' => $pkg->allow_video,
                'max_video_seconds' => $pkg->resolvedVideoMaxSeconds(),
                'benefits' => $pkg->benefits ?? [],
                'usage_count' => (int) $pkg->events_count,
                'used_by' => $pkg->events->map(fn (Event $event) => $event->party_one_name
                    .($event->party_two_name ? ' & '.$event->party_two_name : ''))->first(),
            ]);

        return Inertia::render('client/packages/Index', [
            'packages' => $availablePackages,
        ]);
    }
}
