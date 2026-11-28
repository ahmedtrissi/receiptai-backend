<?php

namespace App\Services;

use Symfony\Component\HttpClient\HttpClient;

class BrevoMailService
{
    public function send($to, $subject, $html)
{
    $client = HttpClient::create();

    $response = $client->request('POST', 'https://api.brevo.com/v3/smtp/email', [
        'headers' => [
            'api-key' => env('BREVO_API_KEY'),
            'accept' => 'application/json',
            'content-type' => 'application/json',
        ],

        'json' => [
            'sender' => [
                'name' => env('MAIL_FROM_NAME'),
                'email' => env('MAIL_FROM_ADDRESS'),
            ],
            'to' => [
                ['email' => $to]
            ],
            'subject' => $subject,
            'htmlContent' => $html,
        ],
    ]);

    $status = $response->getStatusCode();
    $body = $response->getContent(false); // 👈 IMPORTANT: don't throw exception

    if ($status >= 400) {
        dd([
            'error' => $body,
            'status' => $status,
        ]);
    }

    return $body;
}
}
