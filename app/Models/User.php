<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'mfa_channel',
        'password',
        'role',
        'status',
        'notification_preferences',
        'avatar',
        'mfa_secret',
        'mfa_enabled',
        'failed_login_attempts',
        'locked_until',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mfa_enabled' => 'boolean',
            'locked_until' => 'datetime',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * Determine if the user wishes to receive a specific channel/type notification.
     */
    public function wantsNotification(string $channel, string $type): bool
    {
        $defaults = [
            'email' => ['warning', 'critical', 'reminder'],
            'sms' => ['critical'],
            'in_app' => ['system', 'warning', 'critical', 'reminder'],
        ];

        $prefs = $this->notification_preferences ?? $defaults;
        
        return in_array($type, $prefs[$channel] ?? []);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLibrarian(): bool
    {
        return $this->role === 'librarian';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function unreadNotifications()
    {
        return $this->notifications()->unread();
    }
}
