<?php

namespace App\View\Components\header;

use App\Services\NotificationService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class NotificationDropdown extends Component
{
    /**
     * Notification service instance.
     */
    protected NotificationService $notificationService;

    /**
     * User notifications.
     */
    public $notifications;

    /**
     * Unread notifications count.
     */
    public $unreadCount;

    /**
     * Create a new component instance.
     */
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
        $this->notifications = $this->notificationService->getUserNotifications(10, 0);
        $this->unreadCount = $this->notificationService->getUnreadCount();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.header.notification-dropdown');
    }
}
