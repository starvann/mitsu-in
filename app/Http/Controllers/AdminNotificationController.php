<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class AdminNotificationController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('admin_area');
        $admin = User::find(Auth::id());
        $unreadCount = $admin->unreadNotifications()->count();
        $etag = md5(implode('|', [
            $admin->notifications()->max('updated_at'),
            $admin->notifications()->count(),
            $unreadCount,
        ]));

        if ($request->header('If-None-Match') === $etag) {
            return response()->noContent(304)->header('ETag', $etag);
        }

        return response()->json([
            'notifications' => $admin->notifications()->latest()->take(20)->get(['id', 'data', 'read_at', 'created_at']),
            'unreadCount' => $unreadCount,
        ])->header('ETag', $etag);
    }

    public function mark_as_read(string $id)
    {
        Gate::authorize('admin_area');
        abort_unless(Str::isUuid($id), 404);

        $admin = User::find(Auth::id());
        $notification = $admin->notifications()->where('id', $id)->first();

        abort_if($notification === null, 404);

        $notification->markAsRead();

        return response()->noContent();
    }
}
