<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user('vendor')->notifications()->paginate(25);

        return view('vendor.notifications.index', compact('notifications'));
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user('vendor')->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        $targetUrl = $notification->data['url'] ?? null;
        if (is_string($targetUrl) && str_starts_with($targetUrl, url('/'))) {
            return redirect()->to($targetUrl);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user('vendor')->unreadNotifications->markAsRead();

        return back()->with('success', 'All notifications marked as read.');
    }
}
