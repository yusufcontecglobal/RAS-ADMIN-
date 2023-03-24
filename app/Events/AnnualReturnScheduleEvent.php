<?php

namespace App\Events;

use App\Models\AnnualReturnSchedule;
use App\Models\Corporate;
use App\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AnnualReturnScheduleEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public AnnualReturnSchedule $annualReturnSchedule;
    public User $user;

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(AnnualReturnSchedule $annualReturnSchedule, User $user)
    {
        $this->annualReturnSchedule = $annualReturnSchedule;
        $this->user = $user;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return \Illuminate\Broadcasting\Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('channel-name');
    }
}
