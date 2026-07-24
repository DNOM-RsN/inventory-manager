<?php

namespace App\Listeners;

use App\Events\PlanCreated;
use App\Events\PlanDeleted;
use App\Events\PlanUpdated;
use App\Models\User;
use App\Services\NotificationService;

class PlanNotificationListener
{
    /**
     * Notification service instance.
     */
    protected NotificationService $notificationService;

    /**
     * Create the event listener.
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Route the event to the correct handler method.
     */
    public function handle(object $event)
    {
        if ($event instanceof PlanCreated) {
            $this->handlePlanCreated($event);
        } elseif ($event instanceof PlanUpdated) {
            $this->handlePlanUpdated($event);
        } elseif ($event instanceof PlanDeleted) {
            $this->handlePlanDeleted($event);
        }
    }

    /**
     * Handle plan created event.
     */
    public function handlePlanCreated(PlanCreated $event)
    {
        // Notify admins and managers about new plan
        $adminsAndManagers = User::whereHas('role', fn ($q) => $q->whereIn('name', ['admin', 'manager']))->get();

        foreach ($adminsAndManagers as $user) {
            $this->notificationService->createNotification(
                $user,
                'plan_created',
                [
                    'planName' => $event->plan->name,
                    'planId' => $event->plan->id,
                    'createdBy' => $event->plan->created_by ? User::find($event->plan->created_by)->name : 'System',
                ]
            );
        }
    }

    /**
     * Handle plan updated event.
     */
    public function handlePlanUpdated(PlanUpdated $event)
    {
        // Notify the plan creator and assignees
        $usersToNotify = [];

        // Add plan creator
        if ($event->plan->created_by) {
            $usersToNotify[] = User::find($event->plan->created_by);
        }

        // Add assignees if any
        if (! empty($event->plan->assigned_to)) {
            $assignees = is_array($event->plan->assigned_to)
                ? $event->plan->assigned_to
                : [$event->plan->assigned_to];

            foreach ($assignees as $assigneeId) {
                $usersToNotify[] = User::find($assigneeId);
            }
        }

        // Remove duplicates and null values
        $usersToNotify = array_filter(array_unique($usersToNotify));

        foreach ($usersToNotify as $user) {
            if ($user) {
                $this->notificationService->createNotification(
                    $user,
                    'plan_updated',
                    [
                        'planName' => $event->plan->name,
                        'planId' => $event->plan->id,
                        'changes' => $event->changes,
                    ]
                );
            }
        }
    }

    /**
     * Handle plan deleted event.
     */
    public function handlePlanDeleted(PlanDeleted $event)
    {
        // Notify admins and managers about deleted plan
        $adminsAndManagers = User::whereHas('role', fn ($q) => $q->whereIn('name', ['admin', 'manager']))->get();

        foreach ($adminsAndManagers as $user) {
            $this->notificationService->createNotification(
                $user,
                'plan_deleted',
                [
                    'planName' => $event->planName,
                    'planId' => $event->planId,
                ]
            );
        }
    }
}
