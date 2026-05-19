<?php

namespace App\Livewire\Forms;

use App\Models\User;
use App\Services\MFAService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    public string $mfaCode = '';
    public bool $requiresMFA = false;
    public ?string $pendingUserId = null;
    public bool $showCaptcha = false;
    public string $captcha = '';

    /**
     * Attempt to authenticate the application's request.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = \App\Models\User::where('email', $this->email)->first();

        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            throw ValidationException::withMessages(['form.email' => 'This account is temporarily locked. Please try again later.']);
        }

        // Validate the credentials without logging the user in yet
        if (! Auth::validate($this->only(['email', 'password']))) {
            RateLimiter::hit($this->throttleKey());

            if ($user) {
                $user->increment('failed_login_attempts');
                if ($user->failed_login_attempts >= 3) {
                    $this->showCaptcha = true;
                }
                if ($user->failed_login_attempts >= 5) {
                    $user->update(['locked_until' => now()->addMinutes(30), 'failed_login_attempts' => 0]);
                    \App\Helpers\NotificationHelper::createForAdmins(
                        'critical',
                        'Account Locked',
                        "User {$user->email} has been locked due to multiple failed login attempts.",
                        route('user-management')
                    );
                }
            }

            throw ValidationException::withMessages(['form.email' => trans('auth.failed')]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['form.email' => 'Your account is currently ' . $user->status . '. Please contact the administrator.']);
        }

        // Check if MFA is enabled
        if ($user->mfa_enabled) {
            $this->requiresMFA = true;
            $this->pendingUserId = $user->id;

            Session::put('mfa_pending_user_id', $user->id);

            // Generate and send a fresh secure 6-digit OTP!
            $mfaService = new MFAService();
            $otp = $mfaService->generateSecret();
            Session::put("mfa_otp_{$user->id}", $otp);
            Session::put("mfa_otp_expiry_{$user->id}", now()->addMinutes(10));
            $user->update(['mfa_secret' => $otp]);
            $mfaService->sendOTP($user, $otp);
            return;
        }

        // Standard direct login if MFA is not enabled
        Auth::attempt($this->only(['email', 'password']), $this->remember);

        $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);
        RateLimiter::clear($this->throttleKey());

        session()->regenerate();
        $this->getComponent()->redirect(route('dashboard'), navigate: true);
    }

    /**
     * Verify MFA code
     */
    public function verifyMFA(): void
    {
        $this->validate([
            'mfaCode' => 'required|string|digits:6',
        ]);

        $pendingUserId = Session::get('mfa_pending_user_id');
        if (!$pendingUserId) {
            $this->requiresMFA = false;
            return;
        }

        $user = User::find($pendingUserId);
        if (!$user) {
            $this->requiresMFA = false;
            Session::forget('mfa_pending_user_id');
            throw ValidationException::withMessages(['form.mfaCode' => 'Session expired. Please login again.']);
        }

        $mfaService = new MFAService();
        if (!$mfaService->verifyCode($user->mfa_secret, $this->mfaCode)) {
            RateLimiter::hit($this->throttleKey());
            throw ValidationException::withMessages(['form.mfaCode' => 'Invalid MFA code.']);
        }

        // Re-authenticate the user
        Auth::login($user, $this->remember);
        $user->update(['failed_login_attempts' => 0, 'locked_until' => null]);
        RateLimiter::clear($this->throttleKey());
        Session::forget('mfa_pending_user_id');

        session()->regenerate();
        $this->getComponent()->redirect(route('dashboard'), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
