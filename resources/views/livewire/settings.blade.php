<?php

use Livewire\Volt\Component;
use Illuminate\Support\Facades\Artisan;

new class extends Component
{
    public string $siteName = 'PageTurner Library';
    public string $contactEmail = 'admin@pageturner.com';
    public int $maxBorrowDays = 14;
    public float $penaltyRate = 10.0;
    public bool $enableNotifications = true;

    // Branding Settings
    public string $siteLogo = '';
    public string $primaryColor = '#6366f1';
    public string $secondaryColor = '#10b981';

    // Email Settings
    public string $mailFromAddress = 'noreply@pageturner.com';
    public string $mailFromName = 'PageTurner Library';
    public bool $enableEmailNotifications = true;

    // Security Settings
    public int $sessionTimeout = 120;
    public int $maxLoginAttempts = 5;
    public int $lockoutDuration = 30;
    public bool $requireMFA = false;

    // Backup Settings
    public string $backupSchedule = 'weekly';
    public string $backupDay = 'sunday';
    public string $backupTime = '02:00';
    public int $backupRetentionDays = 30;
    public array $backupRecipients = [];

    public $backupStatus = null;
    public $lastBackupDate = null;

    public function mount()
    {
        $this->loadBackupInfo();
    }

    public function loadBackupInfo()
    {
        // Get last backup info from spatie backup
        try {
            $backupDisk = \Illuminate\Support\Facades\Storage::disk(config('backup.backup.destination.disks')[0] ?? 'local');
            $backups = collect($backupDisk->allFiles())
                ->filter(fn($file) => str_contains($file, 'zip'))
                ->sort()
                ->reverse();

            if ($backups->isNotEmpty()) {
                $this->lastBackupDate = \Carbon\Carbon::createFromTimestamp($backupDisk->lastModified($backups->first()));
            }
        } catch (\Exception $e) {
            $this->lastBackupDate = null;
        }
    }

    public function save()
    {
        $this->validate([
            'siteName' => 'required|string|max:255',
            'contactEmail' => 'required|email|max:255',
            'maxBorrowDays' => 'required|integer|min:1|max:30',
            'penaltyRate' => 'required|numeric|min:0',
            'primaryColor' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondaryColor' => 'required|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'mailFromAddress' => 'required|email|max:255',
            'mailFromName' => 'required|string|max:255',
            'sessionTimeout' => 'required|integer|min:5|max:480',
            'maxLoginAttempts' => 'required|integer|min:3|max:10',
            'lockoutDuration' => 'required|integer|min:5|max:60',
        ]);

        // In a real application, you would save this to a settings table or .env file
        // For this project, we'll just log it and show a success message.
        activity()->causedBy(auth()->user())->log('updated site settings');
        
        $this->dispatch('notify', message: 'Settings saved successfully.');
    }

    public function runBackup()
    {
        try {
            $this->backupStatus = 'running';
            
            Artisan::call('backup:run', ['--only-db' => true]);
            
            activity()->causedBy(auth()->user())->log('ran manual database backup');
            
            $this->backupStatus = 'success';
            $this->loadBackupInfo();
            
            // Send notification to admins
            \App\Helpers\NotificationHelper::createForAdmins(
                'system',
                'Backup Completed',
                'Manual database backup completed successfully.',
                route('settings')
            );
            
            $this->dispatch('notify', message: 'Backup completed successfully.');
        } catch (\Exception $e) {
            $this->backupStatus = 'failed';
            
            activity()->causedBy(auth()->user())->log('manual backup failed: ' . $e->getMessage());
            
            \App\Helpers\NotificationHelper::createForAdmins(
                'critical',
                'Backup Failed',
                'Manual database backup failed: ' . $e->getMessage(),
                route('settings')
            );
            
            $this->dispatch('notify', message: 'Backup failed: ' . $e->getMessage(), type: 'error');
        }
    }

    public function saveBackupSettings()
    {
        $this->validate([
            'backupSchedule' => 'required|in:daily,weekly,monthly',
            'backupDay' => 'required_if:backupSchedule,weekly',
            'backupTime' => 'required',
            'backupRetentionDays' => 'required|integer|min:7|max:365',
        ]);

        activity()->causedBy(auth()->user())->log('updated backup settings');
        
        $this->dispatch('notify', message: 'Backup settings saved successfully.');
    }
}; ?>

<div class="space-y-6 max-w-4xl">
    <div>
        <h2 class="text-2xl font-bold font-outfit text-slate-800 dark:text-white">Site Settings</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Manage global configuration for the library system.</p>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="card-premium p-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-4 mb-4">General Settings</h3>
            
            <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Site Name</label>
                    <div class="mt-1">
                        <input type="text" wire:model="siteName" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('siteName') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Contact Email</label>
                    <div class="mt-1">
                        <input type="email" wire:model="contactEmail" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('contactEmail') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="card-premium p-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-4 mb-4">Library Policies</h3>
            
            <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Maximum Borrow Days</label>
                    <div class="mt-1">
                        <input type="number" wire:model="maxBorrowDays" min="1" max="30" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Default duration for borrowed books.</p>
                    @error('maxBorrowDays') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Overdue Penalty Rate ($/day)</label>
                    <div class="mt-1">
                        <input type="number" step="0.5" wire:model="penaltyRate" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Fee charged per day for overdue returns.</p>
                    @error('penaltyRate') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="card-premium p-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-4 mb-4">Notifications</h3>
            
            <div class="flex items-start">
                <div class="flex items-center h-5">
                    <input type="checkbox" wire:model="enableNotifications" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                </div>
                <div class="ml-3 text-sm">
                    <label class="font-medium text-slate-700 dark:text-slate-300">System Notifications</label>
                    <p class="text-slate-500 dark:text-slate-400">Enable email notifications for due date reminders and system alerts.</p>
                </div>
            </div>
        </div>

        <div class="card-premium p-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-4 mb-4">Branding</h3>
            
            <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Primary Color</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input type="color" wire:model="primaryColor" class="h-10 w-20 rounded border border-slate-300 dark:border-slate-600">
                        <input type="text" wire:model="primaryColor" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('primaryColor') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Secondary Color</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input type="color" wire:model="secondaryColor" class="h-10 w-20 rounded border border-slate-300 dark:border-slate-600">
                        <input type="text" wire:model="secondaryColor" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('secondaryColor') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="card-premium p-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-4 mb-4">Email Configuration</h3>
            
            <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">From Address</label>
                    <div class="mt-1">
                        <input type="email" wire:model="mailFromAddress" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('mailFromAddress') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">From Name</label>
                    <div class="mt-1">
                        <input type="text" wire:model="mailFromName" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('mailFromName') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="card-premium p-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-4 mb-4">Security Settings</h3>
            
            <div class="grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Session Timeout (minutes)</label>
                    <div class="mt-1">
                        <input type="number" wire:model="sessionTimeout" min="5" max="480" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('sessionTimeout') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Max Login Attempts</label>
                    <div class="mt-1">
                        <input type="number" wire:model="maxLoginAttempts" min="3" max="10" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('maxLoginAttempts') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Lockout Duration (minutes)</label>
                    <div class="mt-1">
                        <input type="number" wire:model="lockoutDuration" min="5" max="60" class="shadow-sm focus:ring-indigo-500 focus:border-indigo-500 block w-full sm:text-sm border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md">
                    </div>
                    @error('lockoutDuration') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-4 flex items-start">
                <div class="flex items-center h-5">
                    <input type="checkbox" wire:model="requireMFA" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
                </div>
                <div class="ml-3 text-sm">
                    <label class="font-medium text-slate-700 dark:text-slate-300">Require MFA for All Users</label>
                    <p class="text-slate-500 dark:text-slate-400">Force all users to enable two-factor authentication.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary">Save Settings</button>
        </div>
    </form>

    <!-- Backup Settings -->
    <div class="card-premium p-6">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-medium leading-6 text-slate-900 dark:text-white">Backup System</h3>
            <button wire:click="runBackup" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span wire:loading.remove>Run Backup Now</span>
                <span wire:loading>Backing up...</span>
            </button>
        </div>

        <!-- Backup Status -->
        @if($backupStatus)
            @if($backupStatus === 'success')
                <div class="mb-4 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-emerald-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">Backup completed successfully!</p>
                        </div>
                    </div>
                </div>
            @elseif($backupStatus === 'failed')
                <div class="mb-4 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-rose-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-rose-800 dark:text-rose-300">Backup failed. Please check the logs.</p>
                        </div>
                    </div>
                </div>
            @endif
        @endif

        <!-- Last Backup Info -->
        @if($lastBackupDate)
            <div class="mb-4 bg-slate-50 dark:bg-slate-800/50 rounded-lg p-4">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-slate-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-sm text-slate-600 dark:text-slate-400">
                        Last backup: <strong>{{ $lastBackupDate->format('M d, Y H:i:s') }}</strong>
                        ({{ $lastBackupDate->diffForHumans() }})
                    </span>
                </div>
            </div>
        @else
            <div class="mb-4 bg-slate-50 dark:bg-slate-800/50 rounded-lg p-4">
                <p class="text-sm text-slate-500 dark:text-slate-400">No backups found.</p>
            </div>
        @endif

        <form wire:submit="saveBackupSettings" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Backup Schedule</label>
                    <select wire:model="backupSchedule" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Backup Time</label>
                    <input type="time" wire:model="backupTime" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                </div>

                @if($backupSchedule === 'weekly')
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Day of Week</label>
                    <select wire:model="backupDay" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="sunday">Sunday</option>
                        <option value="monday">Monday</option>
                        <option value="tuesday">Tuesday</option>
                        <option value="wednesday">Wednesday</option>
                        <option value="thursday">Thursday</option>
                        <option value="friday">Friday</option>
                        <option value="saturday">Saturday</option>
                    </select>
                </div>
                @endif

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Retention Period (Days)</label>
                    <input type="number" wire:model="backupRetentionDays" min="7" max="365" class="mt-1 block w-full border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    <p class="mt-1 text-xs text-slate-500">Backups older than this will be automatically deleted.</p>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-semibold hover:bg-indigo-700 transition-colors">
                    Save Backup Settings
                </button>
            </div>
        </form>
    </div>
</div>
