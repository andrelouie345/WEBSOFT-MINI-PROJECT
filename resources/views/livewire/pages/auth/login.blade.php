<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        if ($this->form->requiresMFA) {
            $this->form->verifyMFA();
        } else {
            $this->validate();
            $this->form->authenticate();
        }

        if ($this->form->requiresMFA) {
            return;
        }

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="space-y-6">
    <!-- Header Title -->
    <div class="text-center sm:text-left mb-2">
        <h2 class="text-2xl font-extrabold font-outfit text-white tracking-tight">
            {{ $form->requiresMFA ? 'Two-Factor Check' : 'Account Sign In' }}
        </h2>
        <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
            {{ $form->requiresMFA ? 'Please verify your identity using the verification code below.' : 'Access your PageTurner personal library dashboard portal.' }}
        </p>
    </div>

    <!-- Session Status Alerts -->
    @if (session('status'))
        <div class="p-3.5 bg-emerald-950/20 border border-emerald-900/30 text-emerald-400 text-xs rounded-xl font-medium">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="login" class="space-y-5">
        @if(!$form->requiresMFA)
            <!-- Email Address Input -->
            <div class="space-y-1.5">
                <label for="email" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.2h.01"/></svg>
                    </div>
                    <input wire:model="form.email" id="email" type="email" name="email" required autofocus autocomplete="username" class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out" placeholder="e.g. librarian@pageturner.com">
                </div>
                @error('form.email') <span class="text-xs text-rose-500 mt-1 block font-medium">{{ $message }}</span> @enderror
            </div>

            <!-- Password Input -->
            <div class="space-y-1.5">
                <div class="flex justify-between items-center">
                    <label for="password" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Security Password</label>
                    @if (Route::has('password.request'))
                        <a class="text-xs text-slate-500 hover:text-indigo-400 transition-colors font-medium" href="{{ route('password.request') }}" wire:navigate>
                            Forgot Password?
                        </a>
                    @endif
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                    <input wire:model="form.password" id="password" type="password" name="password" required autocomplete="current-password" class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out" placeholder="••••••••">
                </div>
                @error('form.password') <span class="text-xs text-rose-500 mt-1 block font-medium">{{ $message }}</span> @enderror
            </div>

            <!-- Remember Me Checked Options -->
            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center cursor-pointer select-none">
                    <input wire:model="form.remember" id="remember" type="checkbox" name="remember" class="w-4.5 h-4.5 rounded bg-slate-950/60 border-slate-800 text-indigo-500 shadow-sm focus:ring-indigo-500 focus:ring-offset-slate-950 transition duration-150 ease-in-out">
                    <span class="ms-2 text-xs font-semibold text-slate-400 hover:text-slate-350 transition-colors">Keep me signed in</span>
                </label>
            </div>
        @endif

        <!-- CAPTCHA Verification Layer (Failed Attempt Security) -->
        @if($form->showCaptcha && !$form->requiresMFA)
            <div class="p-4 bg-amber-500/5 dark:bg-amber-950/10 rounded-xl border border-amber-900/30 space-y-3">
                <div>
                    <label for="captcha" class="text-xs font-bold text-amber-400 uppercase tracking-wider block">Security Captcha</label>
                    <p class="text-[10px] text-slate-400 mt-0.5">Please match the numeric code shown to block automated requests.</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-slate-950/80 border border-slate-800 px-4 py-2.5 rounded-xl font-mono text-sm font-bold tracking-widest text-amber-500 select-none">
                        {{ rand(1000, 9999) }}
                    </div>
                    <input wire:model="form.captcha" id="captcha" type="text" name="captcha" required placeholder="Enter captcha code" class="block w-full px-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out">
                </div>
                @error('form.captcha') <span class="text-xs text-rose-500 block font-medium">{{ $message }}</span> @enderror
            </div>
        @endif

        <!-- MFA Code Validation Layer (Active Two-Factor Profile Protection) -->
        @if($form->requiresMFA)
            <div class="p-5 bg-indigo-500/5 dark:bg-indigo-950/15 rounded-2xl border border-indigo-900/30 space-y-4">
                <div class="text-center">
                    <label for="mfaCode" class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">One-Time Passcode</label>
                    <p class="text-[10px] text-slate-400 mt-1">
                        We have dispatched your secure 6-digit passcode to your registered 
                        <strong>{{ \App\Models\User::find($form->pendingUserId)?->mfa_channel === 'sms' ? 'SMS Phone Number' : 'Email Address' }}</strong>.
                    </p>
                </div>
                
                <div class="relative">
                    <input wire:model="form.mfaCode" id="mfaCode" type="text" name="mfaCode" required maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autofocus class="block w-full text-center text-xl font-extrabold tracking-[0.7em] pl-[0.7em] py-3 bg-slate-950/80 border border-slate-800 rounded-xl text-white placeholder-slate-750 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all" placeholder="000000">
                </div>
                
                @error('form.mfaCode') <span class="text-xs text-rose-500 text-center block font-medium">{{ $message }}</span> @enderror
            </div>
        @endif

        <!-- Action Submit Buttons -->
        <div class="pt-2">
            <button type="submit" class="w-full text-center py-3 px-4 rounded-xl text-sm font-bold bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white shadow-lg shadow-indigo-500/10 hover:shadow-indigo-500/25 transition-all duration-300 flex items-center justify-center space-x-2">
                <span>{{ $form->requiresMFA ? 'Verify Passcode' : 'Secure Log In' }}</span>
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </form>
</div>
