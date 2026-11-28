<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ReceiptAI Admin — @yield('title')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            background-color: #F7F9FC;
            font-family: -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1A1A2E;
        }

        /* ── Sidebar ──────────────────────────────────────────── */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1A3A5C 0%, #0D2137 100%);
            width: 252px;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 10;
        }

        .sidebar .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #fff;
            font-weight: 700;
            font-size: 1.05rem;
            padding: 22px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .sidebar .brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1F6FBF, #1A3A5C);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
            box-shadow: 0 0 0 1px rgba(255,255,255,0.1);
        }

        .sidebar .brand-sub {
            font-size: 0.68rem;
            opacity: 0.5;
            font-weight: 400;
            letter-spacing: 0.3px;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.65);
            padding: 11px 18px;
            border-radius: 10px;
            margin: 3px 12px;
            font-size: 0.92rem;
            font-weight: 500;
            transition: background-color 0.15s, color 0.15s;
        }

        .sidebar .nav-link i { width: 18px; }

        .sidebar .nav-link:hover {
            background-color: rgba(255,255,255,0.08);
            color: #fff;
        }

        .sidebar .nav-link.active {
            background-color: #1F6FBF;
            color: #fff;
        }

        .sidebar .user-box {
            padding: 16px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }

        .sidebar .user-box .user-name {
            color: rgba(255,255,255,0.55);
            font-size: 0.78rem;
            margin-bottom: 8px;
        }

        .btn-logout {
            background-color: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.15);
            color: rgba(255,255,255,0.8);
            font-size: 0.82rem;
            border-radius: 8px;
            transition: background-color 0.15s;
        }

        .btn-logout:hover {
            background-color: rgba(255,255,255,0.14);
            color: #fff;
        }

        /* ── Main content ─────────────────────────────────────── */
        .main-content {
            margin-left: 252px;
            padding: 28px 32px;
        }

        .main-content h4 {
            color: #1A1A2E;
            font-weight: 700;
        }

        /* ── Cards ────────────────────────────────────────────── */
        .stat-card {
            border: 1px solid #E5E9F0;
            border-radius: 16px;
            box-shadow: none;
        }

        .stat-label {
            color: #6B7280;
            font-size: 0.82rem;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.9rem;
            font-weight: 700;
        }

        .text-brand-primary { color: #1F6FBF; }
        .text-brand-success { color: #2DC653; }
        .text-brand-warning { color: #F4A261; }
        .text-brand-danger  { color: #E63946; }

        /* ── Tables ───────────────────────────────────────────── */
        .table thead.table-light th {
            background-color: #F7F9FC;
            color: #6B7280;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid #E5E9F0;
        }

        .table td {
            font-size: 0.88rem;
            vertical-align: middle;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(31,111,191,0.04);
        }

        /* ── Badges ───────────────────────────────────────────── */
        .badge-admin {
            background-color: rgba(244,162,97,0.15);
            color: #B8722E;
            font-weight: 600;
        }
        .badge-user {
            background-color: rgba(107,114,128,0.12);
            color: #6B7280;
            font-weight: 600;
        }
        .badge-success {
            background-color: rgba(45,198,83,0.12);
            color: #2DC653;
            font-weight: 600;
        }
        .badge-danger {
            background-color: rgba(230,57,70,0.12);
            color: #E63946;
            font-weight: 600;
        }

        /* ── Buttons ──────────────────────────────────────────── */
        .btn-brand-primary {
            background-color: #1F6FBF;
            border: none;
            color: #fff;
            font-weight: 600;
            border-radius: 10px;
        }
        .btn-brand-primary:hover {
            background-color: #1A3A5C;
            color: #fff;
        }

        .btn-outline-brand-danger {
            border: 1.5px solid #E63946;
            color: #E63946;
            border-radius: 8px;
        }
        .btn-outline-brand-danger:hover {
            background-color: #E63946;
            color: #fff;
        }

        .form-control:focus {
            border-color: #1F6FBF;
            box-shadow: 0 0 0 3px rgba(31,111,191,0.12);
        }

        .alert-brand-success {
            background-color: rgba(45,198,83,0.08);
            border: 1px solid rgba(45,198,83,0.3);
            color: #1f8a3d;
            border-radius: 10px;
        }
        .alert-brand-danger {
            background-color: rgba(230,57,70,0.08);
            border: 1px solid rgba(230,57,70,0.3);
            color: #E63946;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="sidebar d-flex flex-column">
        <div class="brand">
            <div class="brand-badge">🧾</div>
            <div>
                ReceiptAI
                <div class="brand-sub">Panneau Admin</div>
            </div>
        </div>
        <nav class="nav flex-column mt-3 flex-grow-1">
            <a href="/admin" class="nav-link {{ request()->is('admin') ? 'active' : '' }}">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
            </a>
            <a href="/admin/users" class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}">
                <i class="bi bi-people me-2"></i>Utilisateurs
            </a>
            <a href="/admin/api-usage" class="nav-link {{ request()->is('admin/api-usage') ? 'active' : '' }}">
                <i class="bi bi-graph-up me-2"></i>Utilisation API
            </a>
            <a href="/admin/settings" class="nav-link {{ request()->is('admin/settings') ? 'active' : '' }}">
                <i class="bi bi-gear me-2"></i>Paramètres
            </a>
        </nav>
        <div class="user-box">
            <div class="user-name">
                <i class="bi bi-person-circle me-1"></i>{{ session('admin_user.name') }}
            </div>
            <form method="POST" action="/admin/logout">
                @csrf
                <button class="btn btn-logout btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i>Déconnexion
                </button>
            </form>
        </div>
    </div>

    <div class="main-content">
        @if(session('success'))
            <div class="alert alert-brand-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-brand-danger">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>
