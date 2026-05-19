<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="space-y-6">
    <!-- Header Title -->
    <div class="text-center sm:text-left mb-2">
        <h2 class="text-2xl font-extrabold font-outfit text-white tracking-tight">Create Account</h2>
        <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">
            Register your student credential to access borrow history and explores the catalog.
        </p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <!-- Full Name Input -->
        <div class="space-y-1.5">
            <label for="name" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Full Name</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <input wire:model="name" id="name" type="text" name="name" required autofocus autocomplete="name" class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out" placeholder="e.g. Jane Doe">
            </div>
            @error('name') <span class="text-xs text-rose-500 mt-1 block font-medium">{{ $message }}</span> @enderror
        </div>

        <!-- Email Address Input -->
        <div class="space-y-1.5">
            <label for="email" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Email Address</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.2h.01"/></svg>
                </div>
                <input wire:model="email" id="email" type="email" name="email" required autocomplete="username" class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out" placeholder="e.g. jane@student.com">
            </div>
            @error('email') <span class="text-xs text-rose-500 mt-1 block font-medium">{{ $message }}</span> @enderror
        </div>

        <!-- Password Input -->
        <div class="space-y-1.5">
            <label for="password" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Security Password</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <input wire:model="password" id="password" type="password" name="password" required autocomplete="new-password" class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out" placeholder="••••••••">
            </div>
            @error('password') <span class="text-xs text-rose-500 mt-1 block font-medium">{{ $message }}</span> @enderror
        </div>

        <!-- Confirm Password Input -->
        <div class="space-y-1.5">
            <label for="password_confirmation" class="text-xs font-bold text-slate-300 uppercase tracking-wider">Confirm Password</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="block w-full pl-10 pr-4 py-2.5 bg-slate-950/40 dark:bg-slate-950/50 border border-slate-800/80 rounded-xl text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition duration-150 ease-in-out" placeholder="••••••••">
            </div>
            @error('password_confirmation') <span class="text-xs text-rose-500 mt-1 block font-medium">{{ $message }}</span> @enderror
        </div>

        <div class="flex items-center justify-between pt-2">
            <a class="text-xs text-slate-400 hover:text-indigo-400 font-semibold transition-colors" href="{{ route('login') }}" wire:navigate>
                Already registered? Sign In
            </a>

            <button type="submit" class="py-2.5 px-6 rounded-xl text-xs font-bold bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white shadow-md shadow-indigo-500/10 hover:shadow-indigo-500/20 transition-all duration-300 flex items-center space-x-1.5">
                <span>Register</span>
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            </button>
        </div>
    </form>
</div>
