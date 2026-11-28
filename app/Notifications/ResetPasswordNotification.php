<?php

namespace App\Notifications;

use App\Mail\EmailTheme;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token,
        public string $email
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

public function toMail($notifiable): MailMessage
{
    $url = url('/api/password/reset-form?token=' . $this->token . '&email=' . urlencode($this->email));

    $body = '
        <div style="text-align:center;">
            <div style="font-size:18px; font-weight:600; color:#1A1A2E;">
                Réinitialisation du mot de passe
            </div>
            <div style="margin-top:10px; font-size:14px; color:#6B7280;">
                Cliquez ci-dessous pour réinitialiser votre mot de passe.
            </div>
        </div>
    ';

    $body .= \App\Mail\EmailTheme::button($url, 'Réinitialiser', '#1F6FBF');
    $body .= \App\Mail\EmailTheme::infoBox('⏱️ Expire dans 60 minutes', 'warning');

    $html = \App\Mail\EmailTheme::wrap($body, 'Reset Password ReceiptAI');

    // 🔥 FORCE ERROR VISIBILITY
    try {
        app(\App\Services\BrevoMailService::class)->send(
            $notifiable->email,
            'Réinitialisation du mot de passe — ReceiptAI',
            $html
        );
    } catch (\Throwable $e) {
        dd($e->getMessage()); // 👈 MUST show error if any
    }

    return (new MailMessage)
        ->subject(' ')
        ->line(' ');
}
}
