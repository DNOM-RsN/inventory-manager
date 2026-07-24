<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    protected NotificationService $service;

    public function __construct(NotificationService $service)
    {
        $this->service = $service;
    }

    /**
     * Show the full notifications page.
     */
    public function page()
    {
        $notifications = $this->service->getUserNotifications(100, 0);

        $notifications->each(function ($notification) {
            $notification->created_at_human = $notification->created_at->diffForHumans();
            $notification->is_read = $notification->isRead();
        });

        return view('pages.notifications.index', compact('notifications'));
    }

    /**
     * Return a paginated list of notifications for the authenticated user.
     */
    public function index(Request $request)
    {
        $limit = $request->query('limit', 10);
        $offset = $request->query('offset', 0);
        $notifications = $this->service->getUserNotifications($limit, $offset);

        $notifications->each(function ($notification) {
            $notification->created_at_human = $notification->created_at->diffForHumans();
            $notification->is_read = $notification->isRead();
        });

        return response()->json($notifications);
    }

    /**
     * Return the count of unread notifications.
     */
    public function unreadCount(): Response
    {
        $count = $this->service->getUnreadCount();

        return response()->json(['unread' => $count]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(string $id): Response
    {
        $result = $this->service->markAsRead($id);

        return $result
            ? response()->json(['status' => 'marked'], 200)
            : response()->json(['error' => 'not found or unauthorized'], 404);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): Response
    {
        $updated = $this->service->markAllAsRead();

        return response()->json(['marked' => $updated]);
    }
}
