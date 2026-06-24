<?php

namespace App\Events;

use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AddRecord implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public $group, public $date, public $data) {}

    public function broadcastOn()
    {
        return ['dashboard.' . $this->group];
    }

    public function broadcastAs()
    {
        return 'records.add';
    }

    public function broadcastWhen()
    {
        return Session::isActiveForGroup($this->group)
            && Carbon::parse($this->date)->isCurrentDay();
    }

    public function broadcastWith()
    {
        return $this->data;
    }
}
