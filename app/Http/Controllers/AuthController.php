<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ─── REGISTER ─────────────────────────────────────────────────
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => $validated['password'],
            'role'     => 'user',
        ]);

        try {
            event(new Registered($user));
        } catch (\Exception $e) {
            \Log::warning('Verification email failed: ' . $e->getMessage());
        }

        $token = $user->createToken('receiptai_token')->plainTextToken;

        return response()->json([
            'message'        => 'Compte créé ! Vérifiez votre email pour activer votre compte.',
            'user'           => $user,
            'token'          => $token,
            'email_verified' => false,
        ], 201);
    }

    // ─── LOGIN ────────────────────────────────────────────────────
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Les identifiants sont incorrects.'],
            ]);
        }

        $user->tokens()->delete();
        $token = $user->createToken('receiptai_token')->plainTextToken;

        return response()->json([
            'message'        => 'Connexion réussie.',
            'user'           => $user,
            'token'          => $token,
            'email_verified' => $user->hasVerifiedEmail(),
        ]);
    }

    // ─── LOGOUT ───────────────────────────────────────────────────
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    // ─── ME ───────────────────────────────────────────────────────
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user'           => $request->user(),
            'email_verified' => $request->user()->hasVerifiedEmail(),
        ]);
    }

    // ─── UPDATE PROFILE ───────────────────────────────────────────
    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'   => 'sometimes|string|max:255',
            'email'  => 'sometimes|email|unique:users,email,' . $request->user()->id,
            'avatar' => 'sometimes|string|nullable',
        ]);

        $request->user()->update($validated);

        return response()->json([
            'message' => 'Profil mis à jour.',
            'user'    => $request->user()->fresh(),
        ]);
    }

    // ─── RESEND VERIFICATION EMAIL ─────────────────────────────────
    public function resendVerification(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email déjà vérifié.']);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Email de vérification renvoyé.']);
    }

    // ─── VERIFY EMAIL (browser link) ───────────────────────────────
    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        $expires = $request->query('expires');
        if ($expires && now()->timestamp > $expires) {
            return response('
            <html><body style="font-family:sans-serif;text-align:center;padding:60px;background:#f7f9fc;">
                <div style="max-width:400px;margin:auto;background:white;padding:40px;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,0.08);">
                    <div style="font-size:64px;">⏰</div>
                    <h1 style="color:#E63946;">Lien expiré</h1>
                    <p style="color:#6B7280;">Ce lien a expiré. Demandez-en un nouveau depuis l\'application.</p>
                </div>
            </body></html>', 403)->header('Content-Type', 'text/html');
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return response('
            <html><body style="font-family:sans-serif;text-align:center;padding:60px;background:#f7f9fc;">
                <div style="max-width:400px;margin:auto;background:white;padding:40px;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,0.08);">
                    <div style="font-size:64px;">❌</div>
                    <h1 style="color:#E63946;">Lien invalide</h1>
                    <p style="color:#6B7280;">Ce lien de vérification est invalide.</p>
                </div>
            </body></html>', 403)->header('Content-Type', 'text/html');
        }

        if ($user->hasVerifiedEmail()) {
            return response('
            <html><body style="font-family:sans-serif;text-align:center;padding:60px;background:#f7f9fc;">
                <div style="max-width:400px;margin:auto;background:white;padding:40px;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,0.08);">
                    <div style="font-size:64px;">✅</div>
                    <h1 style="color:#1F6FBF;">Déjà vérifié</h1>
                    <p style="color:#6B7280;">Votre email est déjà vérifié. Retournez sur l\'application.</p>
                </div>
            </body></html>')->header('Content-Type', 'text/html');
        }

        $user->markEmailAsVerified();

        return response('
        <html><body style="font-family:sans-serif;text-align:center;padding:60px;background:#f7f9fc;">
            <div style="max-width:400px;margin:auto;background:white;padding:40px;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,0.08);">
                <div style="font-size:64px;">🎉</div>
                <h1 style="color:#1F6FBF;font-size:24px;">Email vérifié avec succès !</h1>
                <p style="color:#6B7280;line-height:1.6;">
                    Votre compte ReceiptAI est maintenant actif.<br><br>
                    Retournez sur l\'application et appuyez sur<br>
                    <strong style="color:#1A3A5C;">"J\'ai vérifié mon email"</strong>
                </p>
                <div style="margin-top:24px;padding:16px;background:#f0f9f4;border-radius:10px;color:#2DC653;font-weight:bold;font-size:18px;">
                    ✅ Vous pouvez fermer cette page
                </div>
            </div>
        </body></html>')->header('Content-Type', 'text/html');
    }

    // ─── FORGOT PASSWORD ──────────────────────────────────────────
public function forgotPassword(Request $request): JsonResponse
{
    $request->validate([
        'email' => 'required|email|exists:users,email',
    ]);

    $user = \App\Models\User::where('email', $request->email)->first();

    if ($user) {
        $token = app('auth.password.broker')->createToken($user);

        // Build URL from the actual incoming request — same as verify email
        $baseUrl  = $request->getSchemeAndHttpHost();
        $resetUrl = "{$baseUrl}/api/password/reset-form"
                  . "?token={$token}"
                  . "&email=" . urlencode($user->email);

        // Send notification with the real URL directly
        $user->notify(
            new \App\Notifications\ResetPasswordNotification($token, $user->email, $resetUrl)
        );
    }

    return response()->json([
        'message' => 'Si cet email existe, un lien de réinitialisation a été envoyé.',
    ]);
}

 // ─── SHOW RESET FORM (browser) ────────────────────────────────
public function showResetForm(Request $request)
{
    $token = $request->query('token');
    $email = $request->query('email');

    return response('
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Réinitialiser le mot de passe — ReceiptAI</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                   background: #F7F9FC;
                   display: flex; justify-content: center;
                   align-items: center; min-height: 100vh; padding: 20px; }
            .card { background: white; border-radius: 20px; overflow: hidden;
                    max-width: 420px; width: 100%;
                    border: 1px solid #E5E9F0; }
            .header { background: linear-gradient(135deg, #1A3A5C 0%, #0D2137 100%);
                      padding: 36px 24px 28px; text-align: center; }
            .logo-badge { width: 72px; height: 72px; border-radius: 50%;
                          background: #1F6FBF; margin: 0 auto;
                          display: flex; align-items: center; justify-content: center;
                          font-size: 32px; box-shadow: 0 0 0 1px rgba(255,255,255,0.08); }
            .brand { margin-top: 16px; font-size: 22px; font-weight: 700;
                     color: #FFFFFF; letter-spacing: 0.5px; }
            .tagline { margin-top: 4px; font-size: 12px; color: rgba(255,255,255,0.6);
                       letter-spacing: 0.3px; }
            .body-content { padding: 32px; }
            h1 { color: #1A1A2E; font-size: 20px; margin-bottom: 8px; text-align: center;
                 font-weight: 700; }
            p  { color: #6B7280; font-size: 14px; margin-bottom: 24px; text-align: center; line-height: 1.5; }
            label { display: block; font-size: 13px; color: #1A1A2E;
                    font-weight: 600; margin-bottom: 6px; }
            input { width: 100%; padding: 12px 16px; border: 1.5px solid #E5E9F0;
                    border-radius: 10px; font-size: 15px; margin-bottom: 16px;
                    outline: none; transition: border 0.2s; font-family: inherit; }
            input:focus { border-color: #1F6FBF; }
            button { width: 100%; padding: 14px; background: #1F6FBF;
                     color: white; border: none; border-radius: 12px;
                     font-size: 16px; font-weight: 600; cursor: pointer;
                     transition: background 0.2s; font-family: inherit; }
            button:hover { background: #1A3A5C; }
            button:disabled { background: #9CA3AF; cursor: not-allowed; }
            .success { background: #f0f9f4; color: #2DC653; padding: 20px;
                       border-radius: 12px; text-align: center;
                       font-weight: bold; display: none; margin-top: 4px;
                       line-height: 1.6; border: 1px solid rgba(45,198,83,0.3); }
            .success .sub { font-weight: normal; color: #6B7280; font-size: 13px;
                             display: block; margin-top: 6px; }
            .error-box { background: #fef0f0; color: #E63946; padding: 12px;
                         border-radius: 10px; font-size: 13px;
                         display: none; margin-bottom: 16px;
                         border: 1px solid rgba(230,57,70,0.3); }
        </style>
    </head>
    <body>
        <div class="card">
            <div class="header">
                <div class="logo-badge">🧾</div>
                <div class="brand">ReceiptAI</div>
                <div class="tagline">Vos dépenses, intelligentes.</div>
            </div>

            <div class="body-content">
                <h1>Nouveau mot de passe</h1>
                <p>Choisissez un nouveau mot de passe sécurisé pour votre compte.</p>

                <div class="error-box" id="errorBox"></div>

                <form id="resetForm">
                    <label>Nouveau mot de passe</label>
                    <input type="password" id="password"
                           placeholder="Minimum 8 caractères" minlength="8" required>

                    <label>Confirmer le mot de passe</label>
                    <input type="password" id="confirm"
                           placeholder="Répétez le mot de passe" required>

                    <button type="submit" id="btn">Réinitialiser mon mot de passe</button>
                </form>

                <div class="success" id="successBox">
                    ✅ Mot de passe réinitialisé !
                    <span class="sub">Retournez sur l\'application pour vous connecter.</span>
                </div>
            </div>
        </div>

        <script>
            document.getElementById("resetForm").addEventListener("submit", async function(e) {
                e.preventDefault();

                const password = document.getElementById("password").value;
                const confirm  = document.getElementById("confirm").value;
                const errorBox = document.getElementById("errorBox");
                const btn      = document.getElementById("btn");

                errorBox.style.display = "none";

                if (password !== confirm) {
                    errorBox.textContent = "Les mots de passe ne correspondent pas.";
                    errorBox.style.display = "block";
                    return;
                }

                btn.textContent = "Envoi en cours...";
                btn.disabled = true;

                try {
                    const res = await fetch(window.location.origin + "/api/password/reset", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json"
                        },
                        body: JSON.stringify({
                            token: "' . $token . '",
                            email: "' . $email . '",
                            password: password,
                            password_confirmation: confirm
                        })
                    });

                    const data = await res.json();

                    if (res.ok) {
                        document.getElementById("resetForm").style.display = "none";
                        document.getElementById("successBox").style.display = "block";
                    } else {
                        errorBox.textContent = data.message || "Erreur. Réessayez.";
                        errorBox.style.display = "block";
                        btn.textContent = "Réinitialiser mon mot de passe";
                        btn.disabled = false;
                    }
                } catch (err) {
                    errorBox.textContent = "Erreur de connexion. Réessayez.";
                    errorBox.style.display = "block";
                    btn.textContent = "Réinitialiser mon mot de passe";
                    btn.disabled = false;
                }
            });
        </script>
    </body>
    </html>
    ')->header('Content-Type', 'text/html');
}

    // ─── RESET PASSWORD ───────────────────────────────────────────
    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Token invalide ou expiré.',
            ], 400);
        }

        return response()->json([
            'message' => 'Mot de passe réinitialisé avec succès.',
        ]);
    }
}
