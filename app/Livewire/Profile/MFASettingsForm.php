<?php

namespace App\Livewire\Profile;

use App\Services\MFAService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MFASettingsForm extends Component
{
    public bool $mfaEnabled = false;
    public string $phone = '';
    public string $mfaChannel = 'email';
    public string $mfaSecret = '';
    public string $qrCodeUrl = '';
    public string $verificationCode = '';
    public bool $showSetup = false;
    public bool $setupComplete = false;

    public function mount()
    {
        $this->mfaEnabled = Auth::user()->mfa_enabled ?? false;
        $this->phone = Auth::user()->phone ?? '';
        $this->mfaChannel = Auth::user()->mfa_channel ?? 'email';
    }

    public function enableMFA()
    {
        if ($this->mfaChannel === 'sms') {
            $this->validate([
                'phone' => 'required|string|min:7|max:20',
            ]);
        }

        $user = Auth::user();
        $user->update([
            'phone' => $this->phone,
            'mfa_channel' => $this->mfaChannel,
        ]);

        $mfaService = new MFAService();
        $setup = $mfaService->setupMFA($user);
        
        $this->mfaSecret = $setup['secret'];
        $this->qrCodeUrl = $setup['qr_code_url'];
        $this->showSetup = true;
    }

    public function confirmMFA()
    {
        $this->validate([
            'verificationCode' => 'required|string|digits:6',
        ]);

        $mfaService = new MFAService();
        
        if ($mfaService->enableMFA(Auth::user(), $this->verificationCode)) {
            $this->mfaEnabled = true;
            $this->showSetup = false;
            $this->setupComplete = true;
            $this->verificationCode = '';
            
            activity()
                ->performedOn(Auth::user())
                ->causedBy(Auth::user())
                ->log('enabled MFA');
            
            $this->dispatch('notify', message: 'Two-factor authentication enabled successfully.');
        } else {
            $this->addError('verificationCode', 'Invalid verification code. Please try again.');
        }
    }

    public function disableMFA()
    {
        $mfaService = new MFAService();
        $mfaService->disableMFA(Auth::user());
        
        $this->mfaEnabled = false;
        $this->mfaSecret = '';
        $this->qrCodeUrl = '';
        
        activity()
            ->performedOn(Auth::user())
            ->causedBy(Auth::user())
            ->log('disabled MFA');
        
        $this->dispatch('notify', message: 'Two-factor authentication disabled.');
    }

    public function cancelSetup()
    {
        $this->showSetup = false;
        $this->verificationCode = '';
        // Clear the secret that was set during setup
        Auth::user()->update(['mfa_secret' => null]);
    }

    public function render()
    {
        return view('livewire.profile.m-f-a-settings-form');
    }
}
