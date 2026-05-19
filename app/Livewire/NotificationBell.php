<?php

namespace App\Livewire;

use App\Models\Notification;
use Livewire\Component;
use Livewire\Attributes\On;

class NotificationBell extends Component
{
    public $unreadCount = 0;
    public $showDropdown = false;
    public $notifications = [];

    public function mount()
    {
        $this->loadNotifications();
    }

    public function loadNotifications()
    {
        $this->notifications = Notification::forUser(auth()->id())
            ->unread()
            ->latest()
            ->take(5)
            ->get();
        
        $this->unreadCount = Notification::forUser(auth()->id())
            ->unread()
            ->count();
    }

    public function markAsRead($notificationId)
    {
        $notification = Notification::find($notificationId);
        if ($notification && $notification->user_id === auth()->id()) {
            $notification->markAsRead();
            $this->loadNotifications();
            $this->dispatch('notify', message: 'Notification marked as read.');
        }
    }

    public function markAllAsRead()
    {
        Notification::forUser(auth()->id())
            ->unread()
            ->get()
            ->each->markAsRead();
        
        $this->loadNotifications();
        $this->dispatch('notify', message: 'All notifications marked as read.');
    }

    #[On('notification-received')]
    public function refreshNotifications()
    {
        $this->loadNotifications();
    }

    public function render()
    {
        return view('livewire.notification-bell');
    }
}
