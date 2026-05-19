<?php

namespace App\Helpers;

use App\Models\Notification;
use App\Models\User;
use App\Mail\SystemAlertMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationHelper
{
    public static function create($userId, $type, $title, $message, $link = null, $data = null): Notification
    {
        // 1. Create database notification
        $notification = Notification::create([
            'user_id' => $userId,
            'type' => $type, // system, warning, critical, reminder
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'data' => $data,
        ]);

        // Find the matching user object to verify specific preferences
        $user = User::find($userId);
        if ($user) {
            // 2. Email Delivery (Warning, Critical, Reminder)
            if ($user->wantsNotification('email', $type)) {
                try {
                    Mail::to($user->email)->send(new SystemAlertMail($title, $message, $type));
                } catch (\Exception $e) {
                    // Log SMTP exceptions safely without interrupting execution
                    Log::warning("Failed to dispatch alert email to {$user->email} due to SMTP issue: " . $e->getMessage());
                }
            }

            // 3. SMS Delivery (Critical Alerts)
            if ($user->wantsNotification('sms', $type)) {
                // Local/Demo system: log mock SMS message beautifully
                Log::info("[MOCK SMS] Sent to user {$user->name} ({$user->email}) - Type: {$type} - Message: {$message}");
            }
        }

        return $notification;
    }

    public static function createForCurrentUser($type, $title, $message, $link = null, $data = null): Notification
    {
        return self::create(Auth::id(), $type, $title, $message, $link, $data);
    }

    public static function createForAdmins($type, $title, $message, $link = null, $data = null): void
    {
        $adminIds = User::where('role', 'admin')->pluck('id');
        foreach ($adminIds as $adminId) {
            self::create($adminId, $type, $title, $message, $link, $data);
        }
    }

    public static function createForRole($role, $type, $title, $message, $link = null, $data = null): void
    {
        $userIds = User::where('role', $role)->pluck('id');
        foreach ($userIds as $userId) {
            self::create($userId, $type, $title, $message, $link, $data);
        }
    }
}
