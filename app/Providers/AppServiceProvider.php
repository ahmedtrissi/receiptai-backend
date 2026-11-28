<?php

namespace App\Providers;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use App\Mail\EmailTheme;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */


public function boot(): void
{
    VerifyEmail::toMailUsing(function ($notifiable, string $url) {
        $body = '
            <div style="text-align:center;">
                <div style="font-size:18px; font-weight:600; color:#1A1A2E; font-family:Poppins,-apple-system,sans-serif;">
                    Bienvenue, '.e($notifiable->name ?? '').' 👋
                </div>
                <div style="margin-top:10px; font-size:14px; color:#6B7280; line-height:1.6;">
                    Plus qu\'une étape avant de commencer à suivre vos dépenses intelligemment. Confirmez votre adresse email pour activer votre compte.
                </div>
            </div>
        ';
        $body .= EmailTheme::button($url, 'Vérifier mon email', '#1F6FBF');
        $body .= EmailTheme::infoBox('Ce lien expirera dans 60 minutes.', 'info');

        $html = EmailTheme::wrap($body, 'Vérifiez votre adresse email ReceiptAI');
        
        app(\App\Services\BrevoMailService::class)->send(
            $notifiable->email,
            'Vérifiez votre adresse email — ReceiptAI',
            view('emails.raw', ['html' => $html])->render()
        );
        
            // 👇 IMPORTANT: return empty MailMessage
        return (new \Illuminate\Notifications\Messages\MailMessage)
        ->subject(' ')
        ->line(' ');
    });

    ResetPassword::toMailUsing(function ($notifiable, string $token) {
        $url = url(route('password.reset', [
            'token' => $token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $body = '
            <div style="text-align:center;">
                <div style="font-size:18px; font-weight:600; color:#1A1A2E; font-family:Poppins,-apple-system,sans-serif;">
                    Réinitialisation du mot de passe
                </div>
                <div style="margin-top:10px; font-size:14px; color:#6B7280; line-height:1.6;">
                    Vous avez demandé à réinitialiser le mot de passe de votre compte ReceiptAI. Cliquez ci-dessous pour en choisir un nouveau.
                </div>
            </div>
        ';
        $body .= EmailTheme::button($url, 'Réinitialiser mon mot de passe', '#1F6FBF');
        $body .= EmailTheme::infoBox('⏱️ Ce lien expirera dans 60 minutes. Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet email.', 'warning');

        $html = EmailTheme::wrap($body, 'Réinitialisez votre mot de passe ReceiptAI');

        app(\App\Services\BrevoMailService::class)->send(
            $notifiable->email,
            'Réinitialisez votre mot de passe — ReceiptAI',
            view('emails.raw', ['html' => $html])->render()
        );
        
        return (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject(' ')
            ->line(' ');    });
}
}
