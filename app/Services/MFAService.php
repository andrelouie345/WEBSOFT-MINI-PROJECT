<?php

namespace App\Services;

use App\Models\User;
use App\Mail\SystemAlertMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class MFAService
{
    /**
     * Generate a secure 6-digit numeric OTP.
     */
    public function generateSecret(): string
    {
        return str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Setup MFA - Generates OTP, stores it in session, and sends to email/SMS!
     */
    public function setupMFA(User $user): array
    {
        $otp = $this->generateSecret();
        
        // Store in session with 10-minute expiry
        session(["mfa_otp_{$user->id}" => $otp]);
        session(["mfa_otp_expiry_{$user->id}" => now()->addMinutes(10)]);

        // Update database secret as active OTP reference
        $user->update([
            'mfa_secret' => $otp,
        ]);

        // Send code immediately!
        $this->sendOTP($user, $otp);

        return [
            'secret' => $otp,
            'qr_code_url' => '', // No QR url needed
        ];
    }

    /**
     * Send OTP via Email and SMS
     */
    public function sendOTP(User $user, string $otp): void
    {
        $channel = $user->mfa_channel ?? 'email';

        if ($channel === 'email') {
            try {
                Mail::to($user->email)->send(new SystemAlertMail(
                    'Two-Factor Authentication OTP Code',
                    "Your secure 6-digit verification code is: {$otp}. Please enter this code on the application to verify your session. This code is valid for 10 minutes.",
                    'critical'
                ));
            } catch (\Exception $e) {
                Log::warning("Failed to dispatch MFA OTP to {$user->email}: " . $e->getMessage());
            }
        } else {
            // SMS Delivery via Twilio or Fallback Mock
            $sid = env('TWILIO_SID');
            $authToken = env('TWILIO_AUTH_TOKEN');
            $twilioPhone = env('TWILIO_PHONE_NUMBER');
            $phone = $user->phone;

            if ($sid && $authToken && $twilioPhone && $phone) {
                try {
                    $response = Http::asForm()
                        ->withBasicAuth($sid, $authToken)
                        ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                            'To' => $phone,
                            'From' => $twilioPhone,
                            'Body' => "Your PageTurner Library 2FA verification code is: {$otp}. Valid for 10 minutes.",
                        ]);

                    if ($response->failed()) {
                        Log::error("Twilio SMS Dispatch Failed: " . $response->body());
                    } else {
                        Log::info("Real Twilio SMS OTP successfully dispatched to {$phone}");
                    }
                } catch (\Exception $e) {
                    Log::error("Twilio SMS Connection Error: " . $e->getMessage());
                }
            } else {
                $phone = $phone ?? 'Unconfigured Phone';
                Log::info("[MOCK SMS OTP] Dispatched to user {$user->name} at Mobile: {$phone} - Code: {$otp}");
            }
        }
    }

    /**
     * Verify the 6-digit OTP code.
     */
    public function verifyCode(?string $secret, string $code): bool
    {
        $pendingUserId = session('mfa_pending_user_id') ?? auth()->id();
        if ($pendingUserId) {
            $sessionOtp = session("mfa_otp_{$pendingUserId}");
            $sessionOtpExpiry = session("mfa_otp_expiry_{$pendingUserId}");

            if ($sessionOtp && $sessionOtpExpiry && now()->lt($sessionOtpExpiry)) {
                return hash_equals((string)$sessionOtp, trim($code));
            }
        }

        // Fallback comparison to database secret
        return hash_equals((string)$secret, trim($code));
    }

    public function enableMFA(User $user, string $code): bool
    {
        if (!$this->verifyCode($user->mfa_secret, $code)) {
            return false;
        }

        $user->update([
            'mfa_enabled' => true,
        ]);

        // Clear OTP session once enabled
        session()->forget(["mfa_otp_{$user->id}", "mfa_otp_expiry_{$user->id}"]);

        return true;
    }

    public function disableMFA(User $user): void
    {
        $user->update([
            'mfa_enabled' => false,
            'mfa_secret' => null,
        ]);
        session()->forget(["mfa_otp_{$user->id}", "mfa_otp_expiry_{$user->id}"]);
    }
}
