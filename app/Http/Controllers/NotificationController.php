<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    // Show notifications list
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = $user->notifications()->orderBy('created_at', 'desc');

        if ($request->filled('type')) {
            $query->where('notification_type', $request->input('type'));
        }

        if ($request->input('status') === 'read') {
            $query->whereNotNull('read_at');
        } elseif ($request->input('status') === 'unread') {
            $query->whereNull('read_at');
        }

        return view('notifications.index', [
            'notifications' => $query->get(),
            'selectedType' => $request->input('type', ''),
            'selectedStatus' => $request->input('status', ''),
            'notificationTypes' => [
                'due_7_days' => 'Due in 7 days',
                'due_3_days' => 'Due in 3 days',
                'due_1_day' => 'Due in 1 day',
                'due_today' => 'Due today',
                'overdue_1_day' => '1 day overdue',
                'overdue_3_days' => '3 days overdue',
                'overdue_7_days' => '7 days overdue',
            ],
        ]);
    }

    // Mark a single notification as read
    public function markRead(Request $request)
    {
        $id = $request->input('id');
        $user = Auth::user();
        if (!$id) {
            return response()->json(['error' => 'Missing id'], 400);
        }

        $notification = $user->notifications()->where('id', $id)->first();
        if ($notification) {
            $notification->markAsRead();
            return redirect()->route('notifications');
        }

        return redirect()->route('notifications')->with('error', 'Notification not found.');
    }

    // Delete a notification without deleting underlying tasks
    public function destroy($id)
    {
        $user = Auth::user();
        $notification = $user->notifications()->where('id', $id)->first();

        if (!$notification) {
            return redirect()->route('notifications')->with('error', 'Notification not found.');
        }

        $notification->delete();
        return redirect()->route('notifications')->with('success', 'Notification deleted. Your tasks remain unchanged.');
    }

    // Mark all notifications as read
    public function markAllRead()
    {
        $user = Auth::user();
        $user->unreadNotifications->markAsRead();
        return redirect()->route('notifications');
    }
}
