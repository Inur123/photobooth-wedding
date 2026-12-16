<?php

namespace App\Events;

use App\Models\Contribution;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ContributionUpdated implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Contribution $contribution) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        $event = $this->contribution->event;
        if (! $event) {
            return [];
        }

        return [
            new Channel('events.'.$event->slug),
            new PrivateChannel('events.'.$event->id.'.owner'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ContributionUpdated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
