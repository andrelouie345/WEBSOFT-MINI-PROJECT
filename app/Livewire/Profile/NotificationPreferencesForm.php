<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationPreferencesForm extends Component
{
    public array $emailPrefs = [];
    public array $smsPrefs = [];
    public array $inAppPrefs = [];

    public function mount()
    {
        $user = Auth::user();
        
        $defaults = [
            'email' => ['warning', 'critical', 'reminder'],
            'sms' => ['critical'],
            'in_app' => ['system', 'warning', 'critical', 'reminder'],
        ];

        $prefs = $user->notification_preferences ?? $defaults;

        $this->emailPrefs = $prefs['email'] ?? [];
        $this->smsPrefs = $prefs['sms'] ?? [];
        $this->inAppPrefs = $prefs['in_app'] ?? [];
    }

    public function save()
    {
        $user = Auth::user();

        $user->update([
            'notification_preferences' => [
                'email' => $this->emailPrefs,
                'sms' => $this->smsPrefs,
                'in_app' => $this->inAppPrefs,
            ]
        ]);

        activity()
            ->performedOn($user)
            ->causedBy($user)
            ->log('updated notification preferences');

        $this->dispatch('notify', message: 'Notification preferences updated successfully.');
    }

    public function render()
    {
        return view('livewire.profile.notification-preferences-form');
    }
}
