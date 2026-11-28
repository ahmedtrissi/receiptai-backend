<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use App\Notifications\EmailChangeNotification;

class ProfileController extends Controller
{
    // ─── GET PROFILE ──────────────────────────────────────────────
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    // ─── UPDATE PROFILE ───────────────────────────────────────────
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'   => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $user->id,
            'avatar' => 'sometimes|string|nullable|max:100',
        ]);

        // If email is changing — send confirmation instead of updating directly
        if (isset($validated['email']) && $validated['email'] !== $user->email) {
            $pendingEmail = $validated['email'];

            // Save pending email
            $user->update(['pending_email' => $pendingEmail]);

            // Build confirmation URL from the actual request host
            $baseUrl = $request->getSchemeAndHttpHost();
            $token   = base64_encode($user->id . '|' . $pendingEmail . '|' . now()->addHour()->timestamp);
            $confirmUrl = "{$baseUrl}/api/profile/email/confirm?token={$token}";

            \Notification::route('mail', $pendingEmail)
                ->notify(new EmailChangeNotification($confirmUrl, $pendingEmail));

            // Update name/avatar if also sent
            $updateData = array_filter([
                'name'   => $validated['name'] ?? null,
                'avatar' => $validated['avatar'] ?? null,
            ]);
            if (!empty($updateData)) {
                $user->update($updateData);
            }

            return response()->json([
                'message'          => 'Un email de confirmation a été envoyé à ' . $pendingEmail . '. Vérifiez votre boîte mail.',
                'email_pending'    => true,
                'logout_required'  => true,
                'pending_email'    => $pendingEmail,
                'user'             => $user->fresh(),
            ]);
        }

        // No email change — update directly
        $user->update(array_filter([
            'name'   => $validated['name'] ?? null,
            'avatar' => $validated['avatar'] ?? null,
        ]));

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user'    => $user->fresh(),
        ]);
    }

    // ─── CONFIRM EMAIL CHANGE (browser link) ──────────────────────
    public function confirmEmailChange(Request $request)
    {
        $token = $request->query('token');

        if (!$token) {
            return response($this->_emailResultPage(
                '❌', 'Lien invalide',
                'Ce lien est invalide. Veuillez relancer le changement d\'email depuis l\'application.',
                '#E63946'
            ), 400)->header('Content-Type', 'text/html');
        }

        try {
            $decoded = base64_decode($token);
            [$userId, $pendingEmail, $expiry] = explode('|', $decoded);
        } catch (\Exception $e) {
            return response($this->_emailResultPage(
                '❌', 'Lien invalide',
                'Ce lien est invalide. Veuillez relancer le changement d\'email depuis l\'application.',
                '#E63946'
            ), 400)->header('Content-Type', 'text/html');
        }

        // Check expiry
        if (now()->timestamp > (int) $expiry) {
            return response($this->_emailResultPage(
                '⏰', 'Lien expiré',
                'Ce lien a expiré. Demandez un nouveau changement depuis l\'application.',
                '#F4A261'
            ), 403)->header('Content-Type', 'text/html');
        }

        $user = \App\Models\User::find($userId);

        if (!$user || $user->pending_email !== $pendingEmail) {
            return response($this->_emailResultPage(
                '❌', 'Lien invalide',
                'Ce lien est invalide ou a déjà été utilisé.',
                '#E63946'
            ), 403)->header('Content-Type', 'text/html');
        }

        // Apply the email change
        $user->update([
            'email'         => $pendingEmail,
            'pending_email' => null,
        ]);

        return response($this->_emailResultPage(
            '🎉', 'Email mis à jour !',
            'Votre adresse email a été changée avec succès. Retournez sur l\'application et reconnectez-vous avec votre nouvelle adresse.',
            '#2DC653'
        ))->header('Content-Type', 'text/html');
    }

    // ─── CHANGE PASSWORD ──────────────────────────────────────────
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $request->user()->password)) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect.',
            ], 422);
        }

        $request->user()->update(['password' => $request->password]);
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Mot de passe modifié. Veuillez vous reconnecter.',
        ]);
    }

    // ─── CANCEL PENDING EMAIL CHANGE ──────────────────────────────
    public function cancelEmailChange(Request $request): JsonResponse
    {
        $request->user()->update(['pending_email' => null]);

        return response()->json([
            'message' => 'Changement d\'email annulé.',
            'user'    => $request->user()->fresh(),
        ]);
    }

    // ─── THEMED RESULT PAGE (used by confirmEmailChange) ──────────
    private function _emailResultPage(string $emoji, string $title, string $message, string $titleColor): string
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
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="min-height:100vh; background-color:#F7F9FC;">
<tr>
<td align="center" style="padding:40px 16px;">

<table role="presentation" width="100%" style="max-width:420px; background-color:#FFFFFF; border-radius:20px; overflow:hidden; border:1px solid #E5E9F0;" cellpadding="0" cellspacing="0">

    <tr>
    <td style="background:linear-gradient(135deg, #1A3A5C 0%, #0D2137 100%); background-color:#1A3A5C; padding:32px 24px 24px; text-align:center;">
        <div style="width:64px; height:64px; border-radius:50%; background-color:#1F6FBF; margin:0 auto; line-height:64px; font-size:28px;">🧾</div>
        <div style="margin-top:14px; font-size:20px; font-weight:700; color:#FFFFFF; letter-spacing:0.5px;">ReceiptAI</div>
    </td>
    </tr>

    <tr>
    <td style="padding:40px 32px; text-align:center;">
        <div style="font-size:56px; line-height:1;">{$emoji}</div>
        <div style="margin-top:18px; font-size:20px; font-weight:700; color:{$titleColor}; font-family:'Poppins', -apple-system, sans-serif;">
            {$title}
        </div>
        <div style="margin-top:12px; font-size:14px; color:#6B7280; line-height:1.6;">
            {$message}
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
}
