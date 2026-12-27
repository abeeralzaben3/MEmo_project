<?php

namespace App\Http\Controllers\Specialist;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()->memoNotifications();

        return response()->json([
            'unread_count' => (clone $notifications)->where('is_read', false)->count(),
            'notifications' => $notifications->latest('id')->limit(20)->get()->map(self::details(...)),
        ]);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        $item = $request->user()->memoNotifications()->findOrFail($notification);
        $item->update(['is_read' => true]);

        return response()->json(self::details($item));
    }

    private static function details(Notification $item): array
    {
        $assignment = preg_match('/^assignment\.published:([0-9]+)$/D', $item->type, $matches) ? (int) $matches[1] : null;

        return $item->only('id', 'title', 'message', 'is_read', 'created_at') + [
            'read_url' => route('api.specialist.notifications.read', $item->id),
            'url' => match (true) {
                $assignment !== null => route('specialist.dashboard', ['screen' => 'library']),
                $item->type === 'specialist.link.requested' => route('specialist.dashboard', ['screen' => 'link-requests']),
                $item->type === 'session.booking.requested' => route('specialist.dashboard', ['screen' => 'sessions']),
                default => null,
            },
        ];
    }
}
