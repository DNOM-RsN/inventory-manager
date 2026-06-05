<?php

namespace App\Events;

use App\Models\Plan;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlanCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Plan $plan;

    /**
     * Create a new event instance.
     */
    public function __construct(Plan $plan)
    {
        $this->plan = $plan;
    }
}
