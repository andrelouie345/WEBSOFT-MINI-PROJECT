<div class="space-y-6">
    <div>
        <h3 class="text-lg font-medium leading-6 text-gray-900 dark:text-gray-100">Two-Factor Authentication</h3>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Add an extra layer of security to your account using two-factor authentication.</p>
    </div>

    @if($setupComplete)
        <div class="rounded-md bg-green-50 dark:bg-green-900/20 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-green-800 dark:text-green-300">Two-factor authentication has been enabled successfully.</p>
                </div>
            </div>
        </div>
    @endif

    @if($showSetup)
        <!-- MFA Setup -->
        <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-2">Verify OTP Code</h4>
                <p class="text-xs text-gray-600 dark:text-gray-400 mb-4">
                    @if($mfaChannel === 'email')
                        We have sent a secure 6-digit verification code to your registered email address ({{ auth()->user()->email }}). Please enter the code below to complete setup.
                    @else
                        We have sent a secure 6-digit verification code to your mobile phone number ({{ $phone }}). Please enter the code below to complete setup.
                    @endif
                </p>
                
                <div>
                    <input 
                        type="text" 
                        wire:model="verificationCode"
                        class="block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm text-center text-lg tracking-widest font-mono font-bold"
                        placeholder="000000"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        inputmode="numeric"
                    >
                    @error('verificationCode')
                        <p class="mt-2 text-sm text-red-600 dark:text-red-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <button wire:click="cancelSetup" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600">
                    Cancel
                </button>
                <button wire:click="confirmMFA" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-medium hover:bg-indigo-700">
                    Confirm Code
                </button>
            </div>
        </div>
    @else
        <!-- MFA Status -->
        @if($mfaEnabled)
            <div class="rounded-md bg-green-50 dark:bg-green-900/20 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-green-800 dark:text-green-300">Two-factor authentication is currently enabled on your account.</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button wire:click="disableMFA" class="px-4 py-2 border border-red-300 dark:border-red-600 rounded-md text-sm font-medium text-red-700 dark:text-red-300 hover:bg-red-50 dark:hover:bg-red-900/20">
                    Disable 2FA
                </button>
            </div>
        @else
            <div class="space-y-6">
                <div class="rounded-md bg-gray-50 dark:bg-gray-700/50 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Two-factor authentication adds an extra layer of security. Please choose your preferred OTP delivery channel:</p>
                        </div>
                    </div>
                </div>

                <!-- Choice Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Email Choice -->
                    <label class="relative flex p-4 rounded-xl border {{ $mfaChannel === 'email' ? 'border-indigo-500 bg-indigo-500/5' : 'border-slate-200 dark:border-slate-800 bg-transparent' }} cursor-pointer select-none focus:outline-none transition-all duration-200">
                        <input type="radio" wire:model.live="mfaChannel" value="email" class="sr-only">
                        <div class="flex items-center space-x-3 w-full">
                            <div class="p-2 bg-indigo-500/10 text-indigo-500 rounded-lg">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="flex-1">
                                <span class="block text-sm font-bold text-slate-800 dark:text-slate-200">Email Delivery</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400">Receive OTP code at {{ auth()->user()->email }}</span>
                            </div>
                            <div class="shrink-0">
                                <div class="w-5 h-5 rounded-full border flex items-center justify-center {{ $mfaChannel === 'email' ? 'border-indigo-500 bg-indigo-500' : 'border-slate-300 dark:border-slate-700' }}">
                                    @if($mfaChannel === 'email')
                                        <div class="w-2.5 h-2.5 rounded-full bg-white"></div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </label>

                    <!-- SMS Choice -->
                    <label class="relative flex p-4 rounded-xl border {{ $mfaChannel === 'sms' ? 'border-indigo-500 bg-indigo-500/5' : 'border-slate-200 dark:border-slate-800 bg-transparent' }} cursor-pointer select-none focus:outline-none transition-all duration-200">
                        <input type="radio" wire:model.live="mfaChannel" value="sms" class="sr-only">
                        <div class="flex items-center space-x-3 w-full">
                            <div class="p-2 bg-indigo-500/10 text-indigo-500 rounded-lg">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="flex-1">
                                <span class="block text-sm font-bold text-slate-800 dark:text-slate-200">SMS Text Message</span>
                                <span class="block text-[11px] text-slate-500 dark:text-slate-400">Receive OTP text alerts on your phone</span>
                            </div>
                            <div class="shrink-0">
                                <div class="w-5 h-5 rounded-full border flex items-center justify-center {{ $mfaChannel === 'sms' ? 'border-indigo-500 bg-indigo-500' : 'border-slate-300 dark:border-slate-700' }}">
                                    @if($mfaChannel === 'sms')
                                        <div class="w-2.5 h-2.5 rounded-full bg-white"></div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </label>
                </div>

                <!-- Phone number field only visible when SMS delivery is selected -->
                @if($mfaChannel === 'sms')
                    <div class="max-w-md space-y-1.5 pt-2 animate-fade-in">
                        <label for="phone" class="text-xs font-bold text-slate-400 dark:text-slate-300 uppercase tracking-wider">Mobile Phone Number</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            </div>
                            <input wire:model="phone" id="phone" type="text" placeholder="e.g. +639123456789" class="block w-full pl-10 pr-4 py-2 bg-slate-900/40 dark:bg-slate-950/50 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        </div>
                        @error('phone')
                            <p class="text-xs text-rose-500 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button wire:click="enableMFA" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-bold shadow-md shadow-indigo-500/10 hover:shadow-indigo-500/20 transition-all duration-300">
                        Enable 2FA
                    </button>
                </div>
            </div>
        @endif
    @endif
</div>
