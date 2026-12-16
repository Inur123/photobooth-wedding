<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return $user->is_active && (string) $user->id === (string) $id;
});

Broadcast::channel('events.{eventId}.owner', function (User $user, string $eventId) {
    $event = Event::find($eventId);

    return $user->is_active && $user->hasVerifiedEmail() && $event && ((string) $user->id === (string) $event->user_id || (bool) $user->is_admin);
});

Broadcast::channel('admin.events', fn (User $user) => $user->is_active && $user->hasVerifiedEmail() && $user->is_admin);
