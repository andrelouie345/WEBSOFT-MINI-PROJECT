<section class="space-y-6">
    <header>
        <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100 font-outfit">
            {{ __('Notification Preferences') }}
        </h3>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
            {{ __('Configure which channels (In-App, Email, SMS) you wish to receive for system events and alerts.') }}
        </p>
    </header>

    <form wire:submit="save" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- In-App Notifications -->
            <div class="p-5 rounded-2xl bg-slate-50/50 dark:bg-slate-950/20 border border-slate-100 dark:border-slate-800 space-y-4">
                <div class="flex items-center space-x-2.5">
                    <div class="p-1.5 bg-indigo-500/10 text-indigo-500 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    </div>
                    <span class="text-sm font-bold text-slate-800 dark:text-slate-200">In-App Notifications</span>
                </div>
                
                <div class="space-y-3">
                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="inAppPrefs" value="system" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">System Logs</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Successful checkouts, updates, actions.</span>
                        </span>
                    </label>

                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="inAppPrefs" value="warning" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Warning Alerts</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Low stock books, warning notifications.</span>
                        </span>
                    </label>

                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="inAppPrefs" value="critical" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Critical Actions</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Security breaches, locked accounts.</span>
                        </span>
                    </label>

                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="inAppPrefs" value="reminder" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Deadlines & Reminders</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Overdue borrow notifications, fine schedules.</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Email Notifications -->
            <div class="p-5 rounded-2xl bg-slate-50/50 dark:bg-slate-950/20 border border-slate-100 dark:border-slate-800 space-y-4">
                <div class="flex items-center space-x-2.5">
                    <div class="p-1.5 bg-indigo-500/10 text-indigo-500 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <span class="text-sm font-bold text-slate-800 dark:text-slate-200">Email Delivery</span>
                </div>
                
                <div class="space-y-3">
                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="emailPrefs" value="warning" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Warning Alerts</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Receive copy warning notices to your email.</span>
                        </span>
                    </label>

                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="emailPrefs" value="critical" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Critical Actions</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Receive instant critical and security emails.</span>
                        </span>
                    </label>

                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="emailPrefs" value="reminder" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Deadlines & Reminders</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Receive schedule reminders on due dates.</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- SMS Notifications -->
            <div class="p-5 rounded-2xl bg-slate-50/50 dark:bg-slate-950/20 border border-slate-100 dark:border-slate-800 space-y-4">
                <div class="flex items-center space-x-2.5">
                    <div class="p-1.5 bg-indigo-500/10 text-indigo-500 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </div>
                    <span class="text-sm font-bold text-slate-800 dark:text-slate-200">SMS Verification</span>
                </div>
                
                <div class="space-y-3">
                    <label class="flex items-start cursor-pointer select-none">
                        <input type="checkbox" wire:model="smsPrefs" value="critical" class="mt-1 w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950">
                        <span class="ms-3">
                            <span class="block text-xs font-bold text-slate-700 dark:text-slate-300">Security Breaches</span>
                            <span class="block text-[10px] text-slate-500 dark:text-slate-400">Dispatch direct security alerts to your phone.</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end pt-2">
            <button type="submit" class="py-2.5 px-6 rounded-xl text-xs font-bold bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white shadow-md shadow-indigo-500/10 hover:shadow-indigo-500/20 transition-all duration-300 flex items-center space-x-1.5">
                <span>Save Preferences</span>
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </button>
        </div>
    </form>
</section>
