<?php

namespace App\Events;

use App\Models\Event;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EventStatusUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Event $event) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('events.'.$this->event->slug),
            new PrivateChannel('events.'.$this->event->id.'.owner'),
            new PrivateChannel('admin.events'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'EventStatusUpdated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'event_id' => $this->event->id,
            'slug' => $this->event->slug,
            'status' => $this->event->displayStatus()->value,
            'is_open' => $this->event->isOpen(),
            'is_manual_status' => (bool) $this->event->is_manual_status,
        ];
    }
}
