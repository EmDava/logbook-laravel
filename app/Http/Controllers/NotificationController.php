<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    // --- API & WEB HYBRID METHODS ---

    public function index(Request $request)
    {
        $notifications = Notification::where('author_id', auth()->id())
            ->latest('created_at')
            ->paginate(15);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $notifications
            ]);
        }

        return view('notifications.index', compact('notifications'));
    }

    public function unreadCount(Request $request)
    {
        // Method khusus API untuk menampilkan badge jumlah notifikasi di HP
        $count = Notification::where('author_id', auth()->id())
                    ->whereNull('read_at')
                    ->count();

        return response()->json([
            'success' => true,
            'count' => $count
        ]);
    }

    public function markAsRead(Request $request, Notification $notification)
    {
        if ($notification->author_id === auth()->id() && is_null($notification->read_at)) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request)
    {
        Notification::where('author_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'All notifications marked as read'
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function store(Request $request)
    {
        // Method untuk membuat notifikasi manual (misal dari API admin)
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'user_ids' => 'required|array', // Target user (array ID)
            'user_ids.*' => 'exists:users,id',
            'link' => 'nullable|string'
        ]);

        $notification = Notification::create([
            'author_id' => auth()->id(),
            'title' => $validated['title'],
            'body' => $validated['body'],
            'profile' => auth()->user()->profile_picture ?? 'default.png',
            'link' => $validated['link'] ?? null,
        ]);

        // Attach ke user target via pivot table
        foreach ($validated['user_ids'] as $userId) {
            DB::table('user_notifications')->insert([
                'user_id' => $userId,
                'notification_id' => $notification->id,
                'status' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification created successfully',
            'data' => $notification
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        $notification = Notification::where('author_id', auth()->id())->find($id);

        if (!$notification) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted'
        ]);
    }
}