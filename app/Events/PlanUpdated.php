<?php

namespace App\Events;

use App\Models\ContractType;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlanUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public ContractType $plan;

    public array $changes;

    /**
     * Create a new event instance.
     */
    public function __construct(ContractType $plan, array $changes = [])
    {
        $this->plan = $plan;
        $this->changes = $changes;
    }
}
