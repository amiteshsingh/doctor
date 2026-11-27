<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBulkNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index()
    {
        $totalUsers      = User::whereHas('role', fn($q) => $q->where('role', 'user'))->count();
        $usersWithToken  = User::whereHas('role', fn($q) => $q->where('role', 'user'))->whereNotNull('fcm_token')->count();
        $users           = User::whereHas('role', fn($q) => $q->where('role', 'user'))->whereNotNull('fcm_token')->get(['id', 'name', 'email']);
        $logs            = DB::table('notification_logs')->orderByDesc('id')->limit(20)->get();

        return view('admin.notification.index', compact('totalUsers', 'usersWithToken', 'users', 'logs'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'title'   => 'required|string|max:255',
            'message' => 'required|string',
            'target'  => 'required|in:all,specific',
            'image'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $title   = $request->title;
        $message = $request->message;
        $target  = $request->target;
        $sent    = 0;
        $failed  = 0;

        // Upload image if provided
        $imageUrl = null;
        if ($request->hasFile('image')) {
            $file     = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/notifications', $filename, 'public');
            $imageUrl = asset('storage/upload/notifications/' . $filename);
        }

        if ($target === 'all') {
            $users = User::whereHas('role', fn($q) => $q->where('role', 'user'))
                ->whereNotNull('fcm_token')
                ->distinct('fcm_token')
                ->get(['id', 'fcm_token']);
        } else {
            $users = User::where('id', $request->user_id)
                ->whereNotNull('fcm_token')
                ->get(['id', 'fcm_token']);
        }

        $tokens = $users->pluck('fcm_token')->unique()->values()->all();

        $logId = DB::table('notification_logs')->insertGetId([
            'title'        => $title,
            'message'      => $message,
            'target'       => $target,
            'user_id'      => $target === 'specific' ? $request->user_id : null,
            'sent_count'   => 0,
            'failed_count' => 0,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        SendBulkNotification::dispatch(
            $tokens,
            $title,
            $message,
            array_filter(['type' => 'broadcast', 'image' => $imageUrl]),
            $logId
        );

        return redirect()->route('admin.notification.index')
            ->with('success', 'Notification queue mein add ho gaya! 🚀 ' . count($tokens) . ' users ko bheja ja raha hai background mein.');
    }
}
