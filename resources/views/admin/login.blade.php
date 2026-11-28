<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — ReceiptAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #F7F9FC;
        }

        .auth-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* ── Left brand panel ─────────────────────────────────── */
        .brand-panel {
            flex: 1.1;
            background: linear-gradient(135deg, #1A3A5C 0%, #0D2137 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }

        .brand-panel::before,
        .brand-panel::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.06);
        }
        .brand-panel::before { width: 420px; height: 420px; top: -140px; left: -140px; }
        .brand-panel::after  { width: 280px; height: 280px; bottom: -100px; right: -60px; }

        .logo-badge {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1F6FBF, #1A3A5C);
            box-shadow: 0 0 0 1px rgba(255,255,255,0.1), 0 20px 40px rgba(31,111,191,0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 44px;
            position: relative;
            z-index: 1;
        }

        .brand-title {
            margin-top: 26px;
            font-size: 30px;
            font-weight: 700;
            color: #FFFFFF;
            letter-spacing: 0.8px;
            position: relative;
            z-index: 1;
        }

        .brand-tagline {
            margin-top: 6px;
            font-size: 14px;
            color: rgba(255,255,255,0.55);
            letter-spacing: 0.3px;
            position: relative;
            z-index: 1;
        }

        .brand-footer {
            margin-top: 56px;
            font-size: 12px;
            color: rgba(255,255,255,0.3);
            letter-spacing: 0.4px;
            position: relative;
            z-index: 1;
        }

        /* ── Right form panel ─────────────────────────────────── */
        .form-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #FFFFFF;
            padding: 40px;
        }

        .form-card {
            width: 100%;
            max-width: 380px;
        }

        .admin-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: rgba(31,111,191,0.08);
            color: #1F6FBF;
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 20px;
            margin-bottom: 18px;
        }

        .form-heading {
            font-size: 24px;
            font-weight: 700;
            color: #1A1A2E;
            margin-bottom: 6px;
        }

        .form-subtext {
            font-size: 14px;
            color: #6B7280;
            margin-bottom: 32px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #1A1A2E;
            margin-bottom: 6px;
        }

        .form-control {
            padding: 12px 16px;
            border: 1.5px solid #E5E9F0;
            border-radius: 10px;
            font-size: 15px;
        }

        .form-control:focus {
            border-color: #1F6FBF;
            box-shadow: 0 0 0 3px rgba(31,111,191,0.12);
        }

        .btn-admin {
            background-color: #1F6FBF;
            border: none;
            border-radius: 12px;
            padding: 13px;
            font-size: 15px;
            font-weight: 600;
            color: #FFFFFF;
            transition: background-color 0.2s;
        }

        .btn-admin:hover {
            background-color: #1A3A5C;
            color: #FFFFFF;
        }

        .alert-themed {
            background-color: rgba(230,57,70,0.08);
            border: 1px solid rgba(230,57,70,0.25);
            color: #E63946;
            border-radius: 10px;
            font-size: 13.5px;
            padding: 12px 14px;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 24px;
            font-size: 13px;
            color: #6B7280;
            text-decoration: none;
        }
        .back-link:hover { color: #1F6FBF; }

        /* ── Mobile fallback (in case it's ever opened on a phone) ── */
        @media (max-width: 900px) {
            .brand-panel { display: none; }
            .form-panel { flex: 1; }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">

        <!-- ── Left: Brand panel ─────────────────────────────── -->
        <div class="brand-panel">
            <div class="logo-badge">🧾</div>
            <div class="brand-title">ReceiptAI</div>
            <div class="brand-tagline">Vos dépenses, intelligentes.</div>
            <div class="brand-footer">Panneau d'administration</div>
        </div>

        <!-- ── Right: Form panel ─────────────────────────────── -->
        <div class="form-panel">
            <div class="form-card">
                <span class="admin-pill">🔐 Accès administrateur</span>
                <div class="form-heading">Connexion</div>
                <div class="form-subtext">Connectez-vous pour accéder au panneau d'administration.</div>

                @if($errors->any())
                    <div class="alert-themed mb-4">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="/admin/login">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Adresse email</label>
                        <input type="email" name="email" class="form-control w-100"
                               placeholder="example@email.com" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Mot de passe</label>
                        <input type="password" name="password" class="form-control w-100"
                               placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-admin w-100">
                        Se connecter
                    </button>
                </form>

                <a href="/" class="back-link">← Retour à l'accueil</a>
            </div>
        </div>

    </div>
</body>
</html>
