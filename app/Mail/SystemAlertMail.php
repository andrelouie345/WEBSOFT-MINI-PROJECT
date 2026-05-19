<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SystemAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $alertTitle;
    public string $alertMessage;
    public string $type;

    public function __construct(string $alertTitle, string $alertMessage, string $type)
    {
        $this->alertTitle = $alertTitle;
        $this->alertMessage = $alertMessage;
        $this->type = strtoupper($type);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "PageTurner Security/System Alert: {$this->alertTitle}",
        );
    }

    public function content(): Content
    {
        // Custom background colors for different types of alerts
        $badgeBg = match(strtolower($this->type)) {
            'critical' => '#f43f5e',
            'warning' => '#f59e0b',
            'reminder' => '#3b82f6',
            default => '#10b981'
        };

        return new Content(
            htmlString: "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='utf-8'>
                <title>Library System Alert</title>
            </head>
            <body style='font-family: sans-serif; background-color: #f6f9fc; padding: 24px; color: #1e293b;'>
                <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0;'>
                    <!-- Header -->
                    <div style='background-color: #0F1A0B; padding: 24px; text-align: center; border-bottom: 2px solid #4A7C2A;'>
                        <h1 style='color: #F0E3D7; margin: 0; font-size: 20px; font-weight: bold;'>PageTurner Alert System</h1>
                    </div>
                    <!-- Body -->
                    <div style='padding: 32px;'>
                        <span style='display: inline-block; padding: 6px 12px; background-color: {$badgeBg}; color: #ffffff; border-radius: 6px; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 16px;'>
                            {$this->type}
                        </span>
                        <h2 style='color: #1a2e14; margin-top: 0; font-size: 22px; font-weight: bold; margin-bottom: 8px;'>{$this->alertTitle}</h2>
                        <p style='color: #4a5568; line-height: 1.6; font-size: 15px;'>{$this->alertMessage}</p>
                        
                        <div style='margin-top: 32px; padding: 16px; background-color: #f7fafc; border-radius: 8px; border-left: 4px solid #4A7C2A;'>
                            <p style='margin: 0; font-size: 12px; color: #718096; line-height: 1.4;'>
                                This is a secure system alert dispatched automatically on behalf of PageTurner University Library Systems.
                            </p>
                        </div>
                    </div>
                    <!-- Footer -->
                    <div style='background-color: #FAF7F4; padding: 16px; text-align: center; font-size: 11px; color: #a0aec0; border-top: 1px solid #e2e8f0;'>
                        &copy; " . date('Y') . " PageTurner Library. All rights reserved.
                    </div>
                </div>
            </body>
            </html>
            ",
        );
    }
}
