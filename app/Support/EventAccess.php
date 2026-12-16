<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Http\Request;

class EventAccess
{
    public static function canViewPrivate(Request $request, Event $event): bool
    {
        if ($request->query('preview') === 'guest' || $request->query('as') === 'guest') {
            return false;
        }

        return self::hasOwnerPrivilege($request, $event);
    }

    public static function linkValid(Event $event): bool
    {
        return $event->galleryAvailable() && $event->owner_access_token !== null
            && $event->owner_token_expires_at?->isFuture()
            && (! $event->user_id || $event->user?->is_active);
    }

    public static function hasOwnerPrivilege(Request $request, Event $event): bool
    {
        $user = $request->user();
        if ($user?->is_active && $user->hasVerifiedEmail() && ($user->is_admin || $user->id === $event->user_id)) {
            return true;
        }

        $access = $request->session()->get('event_owner.'.$event->id);

        return self::linkValid($event) && is_string($access)
            && hash_equals(hash('sha256', (string) $event->owner_access_token), $access);
    }
}
