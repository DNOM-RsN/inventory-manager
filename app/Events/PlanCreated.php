<?php

namespace App\Events;

use App\Models\ContractType;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlanCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public ContractType $plan;

    /**
     * Create a new event instance.
     */
    public function __construct(ContractType $plan)
    {
        $this->plan = $plan;
    }
}
