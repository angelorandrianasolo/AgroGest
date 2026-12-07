<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);
        return view('notifications.index', compact('notifications'));
    }

    public function markRead(Request $request, string $notification)
    {
        $n = $request->user()->notifications()->where('id', $notification)->firstOrFail();
        $n->markAsRead();
        return back()->with('success', 'Notification marquée comme lue.');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }
}
