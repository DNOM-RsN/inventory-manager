<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlanDeleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $planName;

    public int $planId;

    /**
     * Create a new event instance.
     */
    public function __construct(string $planName, int $planId)
    {
        $this->planName = $planName;
        $this->planId = $planId;
    }
}
