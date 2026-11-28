<?php

namespace App\Notifications;

use App\Mail\EmailTheme;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangeNotification extends Notification
{
    use Queueable;

    public string $confirmUrl;
    public string $newEmail;

    public function __construct(string $confirmUrl, string $newEmail)
    {
        $this->confirmUrl = $confirmUrl;
        $this->newEmail   = $newEmail;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $body = '
            <div style="text-align:center;">
                <div style="font-size:18px; font-weight:600; color:#1A1A2E; font-family:Poppins,-apple-system,sans-serif;">
                    Confirmez votre nouvelle adresse
                </div>
                <div style="margin-top:10px; font-size:14px; color:#6B7280; line-height:1.6;">
                    Vous avez demandé à changer l\'adresse email associée à votre compte ReceiptAI vers :
                </div>
                <div style="margin-top:14px; display:inline-block; padding:10px 18px; background-color:#F7F9FC; border:1px solid #E5E9F0; border-radius:10px; font-size:14px; font-weight:600; color:#1F6FBF;">
                    '.$this->newEmail.'
                </div>
                <div style="margin-top:14px; font-size:13px; color:#6B7280; line-height:1.6;">
                    Cliquez sur le bouton ci-dessous pour confirmer ce changement.
                </div>
            </div>
        ';

        $body .= \App\Mail\EmailTheme::button($this->confirmUrl, 'Confirmer le changement', '#1F6FBF');
        $body .= \App\Mail\EmailTheme::infoBox('⏱️ Ce lien expirera dans 60 minutes. Votre ancienne adresse reste active jusqu\'à confirmation.', 'warning');

        $html = EmailTheme::wrap($body, 'Confirmez votre nouvelle adresse email ReceiptAI');

        return (new MailMessage)
            ->subject('Confirmez votre nouvelle adresse email — ReceiptAI')
            ->view('emails.raw', ['html' => $html]);
    }
}
