<?php

namespace App\Events;

use App\Models\Plan;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlanUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Plan $plan;

    public array $changes;

    /**
     * Create a new event instance.
     */
    public function __construct(Plan $plan, array $changes = [])
    {
        $this->plan = $plan;
        $this->changes = $changes;
    }
}
