<?php

namespace App\Mail;

class EmailTheme
{
    public static function wrap(string $bodyHtml, string $preheader = ''): string
    {
        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ReceiptAI</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F9FC; font-family:-apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">

<span style="display:none; font-size:1px; color:#F7F9FC; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">
    {$preheader}
</span>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F7F9FC; padding:32px 16px;">
<tr>
<td align="center">

<table role="presentation" width="100%" style="max-width:480px; background-color:#FFFFFF; border-radius:20px; overflow:hidden; border:1px solid #E5E9F0;" cellpadding="0" cellspacing="0">

    <!-- Header -->
    <tr>
    <td style="background:linear-gradient(135deg, #1A3A5C 0%, #0D2137 100%); background-color:#1A3A5C; padding:40px 24px 32px; text-align:center;">
        <table role="presentation" align="center" cellpadding="0" cellspacing="0">
        <tr>
        <td align="center">
            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
            <tr>
            <td width="76" height="76" align="center" valign="middle"
                style="width:76px; height:76px; border-radius:50%; background-color:#1F6FBF; background-image:linear-gradient(135deg, #1F6FBF, #1A3A5C); box-shadow:0 0 0 1px rgba(255,255,255,0.08);">
                <span style="font-size:34px; line-height:76px;">🧾</span>
            </td>
            </tr>
            </table>
        </td>
        </tr>
        </table>
        <div style="margin-top:18px; font-size:26px; font-weight:700; color:#FFFFFF; letter-spacing:0.8px; font-family:'Poppins', -apple-system, sans-serif;">
            ReceiptAI
        </div>
        <div style="margin-top:4px; font-size:13px; color:rgba(255,255,255,0.6); letter-spacing:0.3px;">
            Vos dépenses, intelligentes.
        </div>
    </td>
    </tr>

    <!-- Body -->
    <tr>
    <td style="padding:36px 32px 32px;">
        {$bodyHtml}
    </td>
    </tr>

    <!-- Footer -->
    <tr>
    <td style="padding:0 32px 28px; text-align:center;">
        <div style="height:1px; background-color:#E5E9F0; margin-bottom:20px;"></div>
        <div style="font-size:12px; color:#6B7280; line-height:1.6;">
            Cet email a été envoyé par ReceiptAI.<br>
            Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet email.
        </div>
    </td>
    </tr>

</table>

</td>
</tr>
</table>

</body>
</html>
HTML;
    }

    public static function button(string $url, string $label, string $color = '#1F6FBF'): string
    {
        return <<<HTML
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:28px auto 0;">
<tr>
<td align="center" style="border-radius:12px; background-color:{$color};">
    <a href="{$url}" target="_blank"
       style="display:inline-block; padding:15px 36px; font-size:15px; font-weight:600; color:#FFFFFF; text-decoration:none; border-radius:12px; font-family:-apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
        {$label}
    </a>
</td>
</tr>
</table>
HTML;
    }

    public static function infoBox(string $text, string $type = 'info'): string
    {
        $colors = [
            'info'    => ['bg' => '#1F6FBF1A', 'border' => '#1F6FBF4D', 'text' => '#1F6FBF'],
            'warning' => ['bg' => '#F4A2611A', 'border' => '#F4A2614D', 'text' => '#B8722E'],
            'danger'  => ['bg' => '#E639461A', 'border' => '#E639464D', 'text' => '#E63946'],
        ];
        $c = $colors[$type] ?? $colors['info'];

        return <<<HTML
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px; background-color:{$c['bg']}; border:1px solid {$c['border']}; border-radius:12px;">
<tr>
<td style="padding:14px 16px; font-size:13px; color:{$c['text']}; line-height:1.5;">
    {$text}
</td>
</tr>
</table>
HTML;
    }
}
